<?php

namespace App\Console\Commands;

use Aws\S3\S3Client;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Batch-chunks every Switch NSP in B2 that is > 64 MiB and not yet chunked.
 *
 * Runs npshop:chunk-game-v3 per file.  Idempotent: skips files whose
 * manifest.json already exists in B2.  Only processes Switch console games.
 *
 * Types processed:
 *   base   → manifest key: games/<TID>/base/manifest.json
 *   update → manifest key: games/<BASE_TID>/update/manifest.json   (latest per base)
 *   dlc    → manifest key: games/<BASE_TID>/dlc/<PROGRAM_ID>/manifest.json
 *
 * Usage:
 *   php artisan npshop:chunk-all-v3 [--type=base|update|dlc|all] [--limit=N] [--dry-run]
 */
class NpshopChunkAllV3Command extends Command
{
    protected $signature = 'npshop:chunk-all-v3
        {--type=all         : Which types to process: base, update, dlc, all}
        {--limit=0          : Stop after N files (0 = unlimited)}
        {--dry-run          : List candidates without downloading/uploading}
        {--keep-local       : Keep local chunk files after upload}
        {--chunk-size=67108864 : Chunk size in bytes (default 64 MiB)}
        {--regen-install    : Regenerate install.json for already-chunked games (--install-only per game)}
        {--shards=1          : Total de workers paralelos (sharding por CRC32 do titleid)}
        {--shard=0           : Índice deste worker, 0-based (processa só CRC32(titleid) % shards == shard)}
        {--only=             : Só estes BASE titleids (CSV) — prioriza jogos específicos em paralelo}';

    protected $description = 'Batch-chunk all Switch NSPs in B2 > 64 MiB (idempotent, skips already-chunked).';

    private S3Client $s3;
    private string $bucket;
    private int $done = 0;
    private int $skipped = 0;
    private int $failed = 0;
    private int $shard = 0;
    private int $shards = 1;

    public function handle(): int
    {
        $type        = strtolower(trim((string) $this->option('type')));
        $limit       = (int) $this->option('limit');
        $dryRun      = (bool) $this->option('dry-run');
        $keepLocal   = (bool) $this->option('keep-local');
        $chunkSize   = (int) $this->option('chunk-size');
        $regenInstall = (bool) $this->option('regen-install');
        $minSize     = 64 * 1024 * 1024;
        $this->shards = max(1, (int) $this->option('shards'));
        $this->shard  = max(0, min($this->shards - 1, (int) $this->option('shard')));

        if (!in_array($type, ['base', 'update', 'dlc', 'all'], true)) {
            $this->error("--type deve ser base, update, dlc ou all.");
            return self::INVALID;
        }

        if ($this->shards > 1) {
            $this->info("Worker shard {$this->shard}/{$this->shards} (processa só sua fatia por CRC32 do titleid).");
        }

        [$this->s3, $this->bucket] = $this->s3();

        if ($dryRun) {
            $this->warn('[DRY-RUN] Nenhum arquivo será baixado ou enviado.');
        }

        if ($type === 'base' || $type === 'all') {
            $this->processType('base', $minSize, $limit, $dryRun, $keepLocal, $chunkSize, $regenInstall);
            if ($limit > 0 && $this->done >= $limit) {
                goto done;
            }
        }

        if ($type === 'update' || $type === 'all') {
            $this->processType('update', $minSize, $limit, $dryRun, $keepLocal, $chunkSize, $regenInstall);
            if ($limit > 0 && $this->done >= $limit) {
                goto done;
            }
        }

        if ($type === 'dlc' || $type === 'all') {
            $this->processType('dlc', $minSize, $limit, $dryRun, $keepLocal, $chunkSize, $regenInstall);
        }

        done:
        $this->info(sprintf(
            'Concluído: feitos=%d ignorados=%d falhas=%d',
            $this->done, $this->skipped, $this->failed
        ));

        return self::SUCCESS;
    }

    private function processType(
        string $type,
        int    $minSize,
        int    $limit,
        bool   $dryRun,
        bool   $keepLocal,
        int    $chunkSize,
        bool   $regenInstall = false
    ): void {
        $this->info("── Tipo: {$type} ──────────────────────────────────────");

        $rows = $this->fetchCandidates($type, $minSize);
        $this->info("  {$rows->count()} candidatos encontrados.");

        foreach ($rows as $row) {
            if ($limit > 0 && $this->done >= $limit) {
                break;
            }

            $manifestKey = $this->manifestKey($type, $row);
            $installKey  = str_replace('manifest.json', 'install.json', $manifestKey);
            $cdnUrl      = 'https://cdn.example.com/file/npshop/' . $row->url;
            $titleId     = $this->targetTitleId($type, $row);
            $label       = sprintf('%s  %s  %.0f MiB', $titleId, $type, $row->size_bytes / 1048576);

            $hasManifest = $this->manifestExists($manifestKey);

            if ($regenInstall) {
                // Regenerate install.json only for already-chunked games.
                if (!$hasManifest) {
                    $this->skipped++;
                    continue;
                }
                if ($dryRun) {
                    $this->line("  [DRY] regen install  {$label}  →  {$installKey}");
                    $this->done++;
                    continue;
                }
                $this->line("  → regen {$label}");
                $args = [
                    'nsp'              => $label,
                    '--source-url'     => $cdnUrl,
                    '--titleid'        => $titleId,
                    '--content-type'   => $type,
                    '--upload'         => true,
                    '--install-only'   => true,
                ];
            } else {
                // Normal mode: skip already-chunked games.
                if ($hasManifest) {
                    $this->skipped++;
                    continue;
                }
                if ($dryRun) {
                    $this->line("  [DRY] {$label}  →  {$manifestKey}");
                    $this->done++;
                    continue;
                }
                $this->line("  → {$label}");
                $args = [
                    'nsp'            => $label,
                    '--source-url'   => $cdnUrl,
                    '--titleid'      => $titleId,
                    '--content-type' => $type,
                    '--chunk-size'   => (string) $chunkSize,
                    '--upload'       => true,
                ];
                if ($keepLocal) {
                    $args['--keep-local'] = true;
                }
            }

            try {
                $exitCode = $this->callSilently('npshop:chunk-game-v3', $args);
                if ($exitCode === 0) {
                    $this->line("    ✓ " . ($regenInstall ? $installKey : $manifestKey));
                    $this->done++;
                } else {
                    $this->warn("    ✗ exit={$exitCode}  {$label}");
                    $this->recordFailure($label, "exit={$exitCode}");
                    $this->failed++;
                }
            } catch (\Throwable $e) {
                $this->warn("    ✗ {$label}: " . $e->getMessage());
                $this->recordFailure($label, $e->getMessage());
                $this->failed++;
            }
        }
    }

    /**
     * Persiste cada falha num log append-only (o tmux é efêmero e o scrollback
     * rola). Linha = timestamp \t label \t motivo. Pra reconferir/retentar depois.
     */
    private function recordFailure(string $label, string $reason): void
    {
        $line = now()->toDateTimeString() . "\t" . trim($label) . "\t" . trim($reason) . "\n";
        @file_put_contents(
            storage_path('logs/chunk_failures.log'),
            $line,
            FILE_APPEND | LOCK_EX
        );
    }

    /**
     * Returns rows with at least: url, size_bytes, titleid/base_title_id/program_id.
     *
     * @return \Illuminate\Support\Collection<int, object>
     */
    private function fetchCandidates(string $type, int $minSize): \Illuminate\Support\Collection
    {
        $rows = match ($type) {
            'base' => DB::table('games')
                ->where('console', 'Switch')
                ->where('is_active', 1)
                ->whereNull('deleted_at')
                ->where('storage_provider', 'b2')
                ->whereNotNull('url')->where('url', '!=', '')
                ->whereRaw('CAST(fileSize AS UNSIGNED) > ?', [$minSize])
                ->selectRaw('titleid, CAST(fileSize AS UNSIGNED) AS size_bytes, url')
                ->orderBy('titleid')
                ->get()
                ->unique('titleid'),

            'update' => DB::table('game_updates')
                ->join('games', function ($j) {
                    $j->on('game_updates.base_title_id', '=', 'games.titleid')
                      ->where('games.console', 'Switch')
                      ->where('games.is_active', 1)
                      ->whereNull('games.deleted_at');
                })
                ->where('game_updates.storage_provider', 'b2')
                ->whereNotNull('game_updates.url')->where('game_updates.url', '!=', '')
                ->where('game_updates.size_bytes', '>', $minSize)
                ->selectRaw('game_updates.base_title_id, game_updates.program_id, game_updates.size_bytes, game_updates.url')
                ->orderBy('game_updates.base_title_id')
                ->orderByDesc('game_updates.version_int')
                ->get()
                ->unique('base_title_id'), // latest version per base title only

            'dlc' => DB::table('game_dlcs')
                ->join('games', function ($j) {
                    $j->on('game_dlcs.base_title_id', '=', 'games.titleid')
                      ->where('games.console', 'Switch')
                      ->where('games.is_active', 1)
                      ->whereNull('games.deleted_at');
                })
                ->where('game_dlcs.storage_provider', 'b2')
                ->whereNotNull('game_dlcs.url')->where('game_dlcs.url', '!=', '')
                ->where('game_dlcs.size_bytes', '>', $minSize)
                ->selectRaw('game_dlcs.base_title_id, game_dlcs.program_id, game_dlcs.size_bytes, game_dlcs.url')
                ->orderBy('game_dlcs.base_title_id')
                ->get(),

            default => collect(),
        };

        // Filtro --only: só os BASE titleids pedidos (prioriza jogos específicos).
        $only = trim((string) $this->option('only'));
        if ($only !== '') {
            $wanted = collect(explode(',', $only))
                ->map(fn ($t) => strtolower(trim($t)))->filter()->all();
            $baseCol = $type === 'base' ? 'titleid' : 'base_title_id';
            $rows = $rows->filter(function ($r) use ($baseCol, $wanted) {
                return in_array(strtolower(trim((string) ($r->{$baseCol} ?? ''))), $wanted, true);
            })->values();
        }

        // Sharding por CRC32 (PHP crc32 == MySQL CRC32) p/ paralelizar sem corrida.
        if ($this->shards > 1) {
            $col = match ($type) {
                'base' => 'titleid',
                'update' => 'base_title_id',
                'dlc' => 'program_id',
                default => 'titleid',
            };
            $rows = $rows->filter(function ($r) use ($col) {
                $val = strtolower(trim((string) ($r->{$col} ?? '')));
                return $val !== '' && (crc32($val) % $this->shards) === $this->shard;
            })->values();
        }

        return $rows;
    }

    /** B2 key where manifest.json will live. */
    private function manifestKey(string $type, object $row): string
    {
        return match ($type) {
            'base'   => "games/{$row->titleid}/base/manifest.json",
            'update' => "games/{$row->base_title_id}/update/manifest.json",
            // DLC: keyed by the DLC's own program_id so multiple DLCs of the
            // same base can each have their own manifest. The client probes
            // games/<PROGRAM_ID>/dlc/manifest.json (uses DLC TID directly).
            'dlc'    => "games/{$row->program_id}/dlc/manifest.json",
            default  => '',
        };
    }

    /**
     * Title ID to pass to --titleid.
     * - base:   the game's own TID
     * - update: the BASE TID (client probes games/<BASE_TID>/update/manifest.json)
     * - dlc:    the DLC's PROGRAM_ID (client probes games/<PROGRAM_ID>/dlc/manifest.json)
     */
    private function targetTitleId(string $type, object $row): string
    {
        return strtoupper(match ($type) {
            'base'   => $row->titleid,
            'update' => $row->base_title_id,
            'dlc'    => $row->program_id,
            default  => '',
        });
    }

    private function manifestExists(string $key): bool
    {
        try {
            $this->s3->headObject(['Bucket' => $this->bucket, 'Key' => $key]);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /** @return array{0:S3Client,1:string} */
    private function s3(): array
    {
        $c = config('filesystems.disks.b2');
        return [
            new S3Client([
                'version'              => 'latest',
                'region'               => $c['region'],
                'endpoint'             => $c['endpoint'],
                'use_path_style_endpoint' => true,
                'credentials'          => ['key' => $c['key'], 'secret' => $c['secret']],
            ]),
            $c['bucket'],
        ];
    }
}
