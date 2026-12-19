<?php

namespace App\Console\Commands;

use App\Services\Nsp\V3InstallMapExtractor;
use Illuminate\Console\Command;

/**
 * NPShop v3 chunked distribution — build tool WITH an install map (streaming).
 *
 * One run produces: 64 MiB chunks + manifest.json (SHA-256 per chunk) +
 * install.json (the NSP's install map: content layout, decrypted CNMT, ticket).
 *
 * Low disk: never materialises the whole NSP. The chunk stream comes straight
 * from the source (local file OR --source-url via curl), and the install map is
 * built from a handful of cheap range reads (PFS0 header + meta NCA + .tik),
 * decrypting the CNMT in-process (server keys) — no nsz, no 16 GB temp.
 *
 * install.json lets the sysmodule stream-install into NCM (no NSP reconstruction,
 * no on-device crypto): stream each NCA from its nsp_offset -> placeholder, parse
 * cnmt_b64 -> ncmContentMetaDatabaseSet, import the ticket.
 */
class NpshopChunkGameV3Command extends Command
{
    protected $signature = 'npshop:chunk-game-v3
        {nsp : Local path to the NSP (or any label when using --source-url)}
        {--source-url= : Stream the NSP from this HTTP(S) URL (CDN) instead of a local file}
        {--titleid= : 16-hex Title ID (default: from the CNMT)}
        {--content-type= : base|update|dlc (default: from content_meta_type)}
        {--chunk-size=67108864 : Chunk size in bytes (default 64 MiB)}
        {--out= : Local output dir (default storage/app/v3/games/<titleid>/<content_type>)}
        {--upload : Upload manifest + install.json + chunks to B2}
        {--keep-local : Keep local chunk files after --upload}
        {--install-only : Emit/upload only install.json (skip chunking) — for games already chunked}';

    protected $description = 'NPShop v3: NSP -> chunks + manifest + install map (streaming, no nsz, low disk).';

    public function handle(V3InstallMapExtractor $extractor): int
    {
        $nsp = (string) $this->argument('nsp');
        $sourceUrl = trim((string) $this->option('source-url'));
        $chunkSize = (int) $this->option('chunk-size');
        if ($chunkSize < 1024 * 1024) {
            $this->error('--chunk-size too small (min 1 MiB)');
            return self::INVALID;
        }

        if ($sourceUrl === '' && !is_file($nsp)) {
            $this->error("NSP local não encontrado: {$nsp} (ou passe --source-url)");
            return self::FAILURE;
        }

        // 1. Source plumbing: a range reader (for the map) + the total size.
        [$read, $nspSize] = $sourceUrl !== ''
            ? [$this->urlReader($sourceUrl), $this->urlSize($sourceUrl)]
            : [$this->fileReader($nsp), (int) filesize($nsp)];
        if ($nspSize <= 0) {
            $this->error('Não consegui determinar o tamanho do NSP.');
            return self::FAILURE;
        }

        // 2. Install map via cheap range reads + in-process CNMT decryption.
        $this->info('Extraindo mapa de install (range reads + decrypt PHP, sem nsz)...');
        try {
            $map = $extractor->extract($read, $nspSize);
        } catch (\Throwable $e) {
            $this->error('Falha ao extrair mapa: ' . $e->getMessage());
            return self::FAILURE;
        }

        $titleId = strtoupper((string) ($this->option('titleid') ?: $map['title_id']));
        if (!preg_match('/^[0-9A-F]{16}$/', $titleId)) {
            $this->error("Title ID inválido (detectado='{$map['title_id']}'); passe --titleid");
            return self::FAILURE;
        }
        $contentType = strtolower((string) ($this->option('content-type') ?: $this->metaToContentType($map['content_meta_type'])));
        if (!in_array($contentType, ['base', 'update', 'dlc'], true)) {
            $this->error("content-type inválido: {$contentType}");
            return self::FAILURE;
        }

        $install = array_merge(['version' => 3, 'title_id' => $titleId, 'content_type' => $contentType], $map);

        $this->line("  title_id={$titleId} content_type={$contentType} meta_type={$map['content_meta_type']} v={$map['version']}");
        $this->line('  rights_id=' . $map['rights_id'] . ($map['ticket'] ? " ticket@{$map['ticket']['nsp_offset']}+{$map['ticket']['size']}" : ' (sem ticket)'));
        foreach ($map['contents'] as $c) {
            $this->line(sprintf('  NCA %s %-8s off=%d size=%d', substr($c['content_id'], 0, 16), $c['ncm_type_name'], $c['nsp_offset'], $c['size']));
        }

        // install-only: the chunks/manifest already exist; just publish the map.
        if ((bool) $this->option('install-only')) {
            return $this->emitInstallOnly($titleId, $contentType, $install);
        }

        // 3. Stream the NSP into chunks (no temp copy) + emit + upload.
        return $this->chunkAndEmit($nsp, $sourceUrl, $titleId, $contentType, $chunkSize, $install);
    }

    /** Local file range reader. */
    private function fileReader(string $path): callable
    {
        $fh = fopen($path, 'rb');
        return function (int $offset, int $length) use ($fh): string {
            if ($length <= 0) {
                return '';
            }
            fseek($fh, $offset);
            $data = '';
            while (strlen($data) < $length && !feof($fh)) {
                $chunk = fread($fh, $length - strlen($data));
                if ($chunk === false || $chunk === '') {
                    break;
                }
                $data .= $chunk;
            }
            return $data;
        };
    }

    /** HTTP range reader (CDN). */
    private function urlReader(string $url): callable
    {
        return function (int $offset, int $length) use ($url): string {
            if ($length <= 0) {
                return '';
            }
            $end = $offset + $length - 1;
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RANGE => "{$offset}-{$end}",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FAILONERROR => true,
                CURLOPT_CONNECTTIMEOUT => 20,
                CURLOPT_TIMEOUT => 120,
            ]);
            $data = curl_exec($ch);
            curl_close($ch);
            return $data === false ? '' : $data;
        };
    }

    private function urlSize(string $url): int
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_NOBODY => true, CURLOPT_HEADER => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true]);
        $h = curl_exec($ch);
        curl_close($ch);
        if (is_string($h) && preg_match('/content-length:\s*(\d+)/i', $h, $m)) {
            return (int) $m[1];
        }
        return 0;
    }

    /** @param array<string,mixed> $install */
    private function chunkAndEmit(string $nsp, string $sourceUrl, string $titleId, string $contentType, int $chunkSize, array $install): int
    {
        $relDir = "games/{$titleId}/{$contentType}";
        $outDir = rtrim((string) $this->option('out'), '/') ?: storage_path("app/v3/{$relDir}");
        if (!is_dir($outDir) && !mkdir($outDir, 0775, true) && !is_dir($outDir)) {
            $this->error("Cannot create output dir: {$outDir}");
            return self::FAILURE;
        }
        $upload = (bool) $this->option('upload');
        $keepLocal = (bool) $this->option('keep-local');
        [$s3, $bucket] = $upload ? $this->s3() : [null, null];

        // Chunk stream: curl pipe (remote) or file handle (local). Neither keeps
        // more than one 64 MiB chunk on disk at a time.
        $isPipe = $sourceUrl !== '';
        $in = $isPipe
            ? popen('curl -sfL --retry 5 --retry-delay 2 ' . escapeshellarg($sourceUrl), 'r')
            : fopen($nsp, 'rb');
        if (!$in) {
            $this->error('Falha ao abrir a fonte do NSP.');
            return self::FAILURE;
        }

        $subBuf = 4 * 1024 * 1024;
        $fileHash = hash_init('sha256');
        $chunks = [];
        $index = 0;
        $total = 0;
        while (!feof($in)) {
            $name = sprintf('%06d.bin', $index);
            $chunkPath = "{$outDir}/{$name}";
            $out = fopen($chunkPath, 'wb');
            $chunkHash = hash_init('sha256');
            $chunkBytes = 0;
            while ($chunkBytes < $chunkSize && !feof($in)) {
                $data = fread($in, (int) min($subBuf, $chunkSize - $chunkBytes));
                if ($data === '' || $data === false) {
                    break;
                }
                fwrite($out, $data);
                hash_update($chunkHash, $data);
                hash_update($fileHash, $data);
                $chunkBytes += strlen($data);
                $total += strlen($data);
            }
            fclose($out);
            if ($chunkBytes === 0) {
                @unlink($chunkPath);
                break;
            }
            $chunks[] = ['index' => $index, 'name' => $name, 'size' => $chunkBytes, 'sha256' => hash_final($chunkHash)];
            if ($upload) {
                $s3->putObject(['Bucket' => $bucket, 'Key' => "{$relDir}/{$name}", 'SourceFile' => $chunkPath, 'ContentType' => 'application/octet-stream']);
                if (!$keepLocal) {
                    @unlink($chunkPath);
                }
            }
            $this->line(sprintf('  %s  %8.2f MiB%s', $name, $chunkBytes / 1048576, $upload ? ' -> B2' : ''));
            $index++;
        }
        $isPipe ? pclose($in) : fclose($in);

        // Sanity: the streamed size must match the size the map was built against.
        if (isset($install['nsp_size']) && (int) $install['nsp_size'] !== $total) {
            $this->warn("Aviso: nsp_size do mapa ({$install['nsp_size']}) != bytes chunked ({$total}).");
        }

        $manifest = [
            'version' => 3, 'titleid' => $titleId, 'content_type' => $contentType,
            'file_size' => $total, 'chunk_size' => $chunkSize, 'chunk_count' => count($chunks),
            'hash_algorithm' => 'sha256', 'file_sha256' => hash_final($fileHash), 'chunks' => $chunks,
        ];
        $manifestJson = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $installJson = json_encode($install, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        file_put_contents("{$outDir}/manifest.json", $manifestJson);
        file_put_contents("{$outDir}/install.json", $installJson);

        if ($upload) {
            $s3->putObject(['Bucket' => $bucket, 'Key' => "{$relDir}/manifest.json", 'Body' => $manifestJson, 'ContentType' => 'application/json']);
            $s3->putObject(['Bucket' => $bucket, 'Key' => "{$relDir}/install.json", 'Body' => $installJson, 'ContentType' => 'application/json']);
        }

        $this->info(sprintf('Done: %d chunks, %.2f MiB, file_sha256=%s', count($chunks), $total / 1048576, $manifest['file_sha256']));
        $this->info('install.json + manifest.json ' . ($upload ? 'publicados na CDN.' : "em {$outDir}"));
        return self::SUCCESS;
    }

    /** @param array<string,mixed> $install */
    private function emitInstallOnly(string $titleId, string $contentType, array $install): int
    {
        $relDir = "games/{$titleId}/{$contentType}";
        $outDir = rtrim((string) $this->option('out'), '/') ?: storage_path("app/v3/{$relDir}");
        if (!is_dir($outDir) && !mkdir($outDir, 0775, true) && !is_dir($outDir)) {
            $this->error("Cannot create output dir: {$outDir}");
            return self::FAILURE;
        }
        $installJson = json_encode($install, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        file_put_contents("{$outDir}/install.json", $installJson);

        if ((bool) $this->option('upload')) {
            [$s3, $bucket] = $this->s3();
            $s3->putObject(['Bucket' => $bucket, 'Key' => "{$relDir}/install.json", 'Body' => $installJson, 'ContentType' => 'application/json']);
            $this->info("install.json publicado em {$relDir}/install.json");
        } else {
            $this->info("install.json em {$outDir} (use --upload pra publicar)");
        }
        return self::SUCCESS;
    }

    private function metaToContentType(string $metaType): string
    {
        return match ($metaType) {
            'application' => 'base',
            'patch' => 'update',
            'addoncontent' => 'dlc',
            default => 'base',
        };
    }

    /** @return array{0:\Aws\S3\S3Client,1:string} */
    private function s3(): array
    {
        $c = config('filesystems.disks.b2');
        return [new \Aws\S3\S3Client([
            'version' => 'latest', 'region' => $c['region'], 'endpoint' => $c['endpoint'],
            'use_path_style_endpoint' => true,
            'credentials' => ['key' => $c['key'], 'secret' => $c['secret']],
        ]), $c['bucket']];
    }
}
