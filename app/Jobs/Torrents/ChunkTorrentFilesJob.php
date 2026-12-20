<?php

namespace App\Jobs\Torrents;

use App\Models\Torrent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Auto-chunk v3 pós-upload: para cada NSP que o torrent enviou ao B2 (> 64 MiB),
 * roda `npshop:chunk-game-v3 --source-url --upload`, gerando chunks + manifest +
 * install.json. Mantém o NSP inteiro (fallback legado) intacto.
 *
 * Sequencial (um arquivo por vez) para não competir banda e para reportar
 * progresso de forma determinística em torrents.chunk_status.
 */
class ChunkTorrentFilesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 10800; // 3h: chunking faz stream do CDN, pode ser grande
    public int $tries = 1;

    private const CDN_BASE = 'https://cdn.example.com/file/npshop/';
    private const MIN_CHUNK_SIZE = 67108864; // 64 MiB

    /**
     * @param list<array{type:string,base_titleid:string,program_id:string,b2_path:string,size_bytes:int}> $files
     */
    public function __construct(public int $torrentId, public array $files)
    {
    }

    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('chunk-torrent-' . $this->torrentId))->expireAfter($this->timeout + 300),
        ];
    }

    public function handle(): void
    {
        $torrent = Torrent::find($this->torrentId);
        if (!$torrent) {
            return;
        }

        $candidates = array_values(array_filter(
            $this->files,
            fn ($f) => (int) ($f['size_bytes'] ?? 0) >= self::MIN_CHUNK_SIZE
        ));

        if ($candidates === []) {
            $this->writeStatus($torrent, 'skipped', 0, 0, 0, null);
            return;
        }

        $total = count($candidates);
        $done = 0;
        $failed = 0;
        $this->writeStatus($torrent, 'running', $total, 0, 0, null);

        foreach ($candidates as $file) {
            $type = (string) ($file['type'] ?? '');
            $baseTitleId = strtoupper(trim((string) ($file['base_titleid'] ?? '')));
            $programId = strtoupper(trim((string) ($file['program_id'] ?? '')));
            $b2Path = ltrim((string) ($file['b2_path'] ?? ''), '/');

            if (!in_array($type, ['base', 'update', 'dlc'], true) || $b2Path === '') {
                $failed++;
                $this->writeStatus($torrent, 'running', $total, $done, $failed, basename($b2Path));
                continue;
            }

            // titleid passado ao comando + chave do manifest (idempotência) seguem
            // exatamente a convenção do npshop:chunk-all-v3.
            [$titleId, $manifestKey] = match ($type) {
                'base'   => [$baseTitleId, "games/{$baseTitleId}/base/manifest.json"],
                'update' => [$baseTitleId, "games/{$baseTitleId}/update/manifest.json"],
                'dlc'    => [$programId, "games/{$programId}/dlc/manifest.json"],
            };

            if ($titleId === '') {
                $failed++;
                $this->writeStatus($torrent, 'running', $total, $done, $failed, basename($b2Path));
                continue;
            }

            $this->writeStatus($torrent, 'running', $total, $done, $failed, basename($b2Path));

            // Idempotência: pula se já tem manifest (ex.: re-execução / retry).
            if ($this->manifestExists($manifestKey)) {
                $done++;
                $this->writeStatus($torrent, 'running', $total, $done, $failed, basename($b2Path));
                continue;
            }

            try {
                $exit = Artisan::call('npshop:chunk-game-v3', [
                    'nsp'            => sprintf('%s %s', $titleId, $type),
                    '--source-url'   => self::CDN_BASE . $b2Path,
                    '--titleid'      => $titleId,
                    '--content-type' => $type,
                    '--upload'       => true,
                ]);

                if ($exit === 0) {
                    $done++;
                } else {
                    $failed++;
                    Log::warning('ChunkTorrentFilesJob: chunk-game-v3 falhou', [
                        'torrent_id' => $this->torrentId,
                        'titleid'    => $titleId,
                        'type'       => $type,
                        'exit'       => $exit,
                    ]);
                }
            } catch (\Throwable $e) {
                $failed++;
                Log::error('ChunkTorrentFilesJob: exceção no chunk', [
                    'torrent_id' => $this->torrentId,
                    'titleid'    => $titleId,
                    'error'      => $e->getMessage(),
                ]);
            }

            $this->writeStatus($torrent, 'running', $total, $done, $failed, basename($b2Path));
        }

        $state = $failed === 0 ? 'done' : ($done > 0 ? 'partial' : 'failed');
        $this->writeStatus($torrent, $state, $total, $done, $failed, null);
    }

    private function manifestExists(string $key): bool
    {
        try {
            return Storage::disk('b2')->exists($key);
        } catch (\Throwable) {
            return false;
        }
    }

    private function writeStatus(Torrent $torrent, string $state, int $total, int $done, int $failed, ?string $current): void
    {
        $torrent->forceFill([
            'chunk_status' => [
                'state'      => $state,
                'total'      => $total,
                'done'       => $done,
                'failed'     => $failed,
                'current'    => $current,
                'updated_at' => now()->toIso8601String(),
            ],
        ])->save();
    }
}
