<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Setting;
use App\Services\Storage\B2StorageProvider;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

/**
 * Backup do banco → B2 apenas. Não envia para Google Drive e não mantém cópia
 * local persistente: gera o dump num arquivo temporário, faz upload streaming
 * para o B2 e apaga o arquivo local em seguida. Retenção por contagem: mantém
 * os N backups mais recentes no B2 e poda os anteriores.
 *
 * Obs.: o nome do comando (backup:database-gdrive) é mantido por compatibilidade
 * com o disparo no AdminController; o destino agora é exclusivamente o B2.
 */
class BackupDatabaseToGoogleDrive extends Command
{
    protected $signature = 'backup:database-gdrive
        {--user=4809 : Usuario para atribuir o status do backup (apenas registro)}
        {--keep=15 : Quantidade de backups mais recentes a manter no B2}
        {--b2-path=database backups : Caminho da pasta no B2}
        {--skip-upload : Gera o dump local sem enviar ao B2 (debug; mantem o arquivo local)}';

    protected $description = 'Gera backup comprimido do banco e envia para o B2 (sem Google Drive, sem copia local persistente).';

    public function handle(B2StorageProvider $b2StorageProvider): int
    {
        $userId = (int) $this->option('user');
        $keep = max(1, (int) $this->option('keep'));
        $b2Path = trim(str_replace('\\', '/', (string) $this->option('b2-path')), '/');
        if ($b2Path === '') {
            $b2Path = 'database backups';
        }
        $skipUpload = (bool) $this->option('skip-upload');

        // Usuário é apenas para atribuição de status (não há mais dependência de Google).
        $user = $userId > 0 ? User::query()->find($userId) : null;

        $db = config('database.connections.mysql');
        $database = (string) ($db['database'] ?? '');
        $username = (string) ($db['username'] ?? '');
        $password = (string) ($db['password'] ?? '');
        $host = (string) ($db['host'] ?? '127.0.0.1');
        $port = (string) ($db['port'] ?? '3306');

        if ($database === '' || $username === '') {
            $this->storeStatus([
                'status' => 'failed',
                'message' => 'Configuracao MySQL incompleta para gerar backup.',
                'user_id' => $user?->id,
                'user_email' => $user?->email,
            ]);
            $this->error('Configuracao MySQL incompleta para gerar backup.');
            return self::FAILURE;
        }

        $backupDir = storage_path('app/tmp/db-backups');
        if (!is_dir($backupDir) && !mkdir($backupDir, 0775, true) && !is_dir($backupDir)) {
            $this->storeStatus([
                'status' => 'failed',
                'message' => "Nao foi possivel criar {$backupDir}",
                'user_id' => $user?->id,
            ]);
            $this->error("Nao foi possivel criar {$backupDir}");
            return self::FAILURE;
        }

        $timestamp = now()->format('Ymd_His');
        $filename = "{$database}_{$timestamp}.sql.gz";
        $filePath = $backupDir . DIRECTORY_SEPARATOR . $filename;

        $dumpPipeline = sprintf(
            'mysqldump -h%s -P%s -u%s --single-transaction --routines --triggers --no-tablespaces %s | gzip -c > %s',
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($username),
            escapeshellarg($database),
            escapeshellarg($filePath),
        );
        $shellCommand = '/bin/bash -o pipefail -c ' . escapeshellarg($dumpPipeline);

        $this->info("Gerando backup temporario em {$filePath}");

        // Pass credentials through the child environment, not the visible argv.
        $process = Process::fromShellCommandline(
            $shellCommand,
            base_path(),
            ['MYSQL_PWD' => $password]
        );
        $process->setTimeout(null);
        $process->run();
        $exitCode = $process->getExitCode() ?? self::FAILURE;
        $output = preg_split('/\R/', trim($process->getErrorOutput())) ?: [];
        if ($exitCode !== 0 || !is_file($filePath) || filesize($filePath) === 0) {
            @unlink($filePath);
            $message = trim(implode("\n", $output));
            $this->storeStatus([
                'status' => 'failed',
                'message' => $message !== '' ? $message : 'Falha ao gerar backup do banco.',
                'user_id' => $user?->id,
            ]);
            $this->error('Falha ao gerar backup do banco.');
            Log::error('Database backup generation failed', ['output' => $output, 'exit_code' => $exitCode]);
            return self::FAILURE;
        }

        $size = (int) filesize($filePath);
        $this->info('Backup gerado: ' . $this->formatBytes($size));

        if ($skipUpload) {
            // Modo debug: mantém o arquivo local e não envia.
            $this->storeStatus([
                'status' => 'local_only',
                'message' => 'Backup gerado localmente sem upload (skip-upload).',
                'user_id' => $user?->id,
                'local_path' => $filePath,
                'local_size_bytes' => $size,
                'local_size_human' => $this->formatBytes($size),
            ]);
            $this->warn('skip-upload: backup mantido localmente, sem envio ao B2.');
            return self::SUCCESS;
        }

        $b2FilePath = $b2Path . '/' . $filename;
        $b2Pruned = 0;

        try {
            $this->info('Enviando backup para o B2 (streaming)...');
            $uploaded = $this->streamUploadToB2($filePath, $b2FilePath);

            if (!$uploaded) {
                $this->storeStatus([
                    'status' => 'failed',
                    'message' => 'Falha ao enviar backup para o B2.',
                    'user_id' => $user?->id,
                    'local_size_bytes' => $size,
                    'b2_file_path' => $b2FilePath,
                ]);
                $this->error('Falha ao enviar backup para o B2.');
                Log::error('Database backup B2 upload failed', ['file' => $b2FilePath]);
                return self::FAILURE;
            }

            $this->info('Upload B2 concluido. Path: ' . $b2FilePath);

            $b2Pruned = $this->pruneB2BackupsKeepLatest($b2StorageProvider, $b2Path, $keep);
            if ($b2Pruned > 0) {
                $this->info("Retencao B2: {$b2Pruned} backup(s) antigo(s) removido(s) (mantendo {$keep}).");
            }
        } finally {
            // Nunca manter cópia local persistente.
            @unlink($filePath);
        }

        $this->storeStatus([
            'status' => 'ok',
            'message' => "Backup enviado ao B2 (mantendo os {$keep} mais recentes).",
            'user_id' => $user?->id,
            'user_email' => $user?->email,
            'local_size_bytes' => $size,
            'local_size_human' => $this->formatBytes($size),
            'b2_uploaded' => true,
            'b2_path' => $b2Path,
            'b2_file_path' => $b2FilePath,
            'b2_remote_pruned' => $b2Pruned,
            'keep' => $keep,
        ]);

        Log::info('Database backup completed (B2-only)', [
            'database' => $database,
            'size' => $size,
            'b2_file_path' => $b2FilePath,
            'b2_remote_pruned' => $b2Pruned,
            'keep' => $keep,
        ]);

        return self::SUCCESS;
    }

    /**
     * Upload streaming para o B2 via AWS MultipartUploader (lê do disco em
     * partes, memória constante ~100MB independente do tamanho do dump).
     * Evita o uploadLocalFile do provider, cujo multipart manual bufferiza
     * todas as partes em memória e estoura em dumps grandes.
     */
    private function streamUploadToB2(string $filePath, string $b2Key): bool
    {
        $handle = @fopen($filePath, 'rb');
        if (!is_resource($handle)) {
            Log::error('Backup B2: nao foi possivel abrir o dump para streaming.', ['file' => $filePath]);
            return false;
        }

        try {
            $disk = \Illuminate\Support\Facades\Storage::disk('b2');
            if (!method_exists($disk, 'getClient')) {
                Log::error('Backup B2: disco b2 sem getClient().');
                return false;
            }

            $bucket = (string) config('filesystems.disks.b2.bucket', env('B2_BUCKET', ''));
            if ($bucket === '') {
                Log::error('Backup B2: bucket nao configurado.');
                return false;
            }

            $uploader = new \Aws\S3\MultipartUploader($disk->getClient(), $handle, [
                'bucket' => $bucket,
                'key' => $b2Key,
                'part_size' => 16 * 1024 * 1024,
            ]);
            $uploader->upload();

            return true;
        } catch (\Throwable $e) {
            Log::error('Backup B2: falha no streaming multipart.', [
                'file' => $b2Key,
                'error' => $e->getMessage(),
            ]);
            return false;
        } finally {
            if (is_resource($handle)) {
                @fclose($handle);
            }
        }
    }

    /**
     * Mantém os $keep backups mais recentes no B2 e remove os anteriores.
     */
    private function pruneB2BackupsKeepLatest(B2StorageProvider $b2StorageProvider, string $b2Path, int $keep): int
    {
        $files = collect($b2StorageProvider->listFiles($b2Path))
            ->map(fn (array $file) => trim((string) ($file['ObjectName'] ?? '')))
            ->filter(fn (string $name) => $name !== '' && str_ends_with(strtolower($name), '.sql.gz'))
            ->map(fn (string $name) => [
                'name' => $name,
                'ts' => $this->resolveBackupFileTimestampFromFilename($name) ?? 0,
            ])
            ->sortByDesc('ts')
            ->values();

        $deleted = 0;
        $files->slice($keep)->each(function (array $file) use ($b2StorageProvider, $b2Path, &$deleted) {
            $path = trim($b2Path, '/') . '/' . $file['name'];
            if ($b2StorageProvider->deleteFile($path)) {
                $deleted++;
            }
        });

        return $deleted;
    }

    private function resolveBackupFileTimestampFromFilename(string $filename): ?int
    {
        if (!preg_match('/_(\d{8}_\d{6})\.sql\.gz$/i', $filename, $matches)) {
            return null;
        }

        $dt = \DateTimeImmutable::createFromFormat('Ymd_His', (string) ($matches[1] ?? ''), new \DateTimeZone(config('app.timezone', 'UTC')));
        if (!$dt) {
            return null;
        }

        return $dt->getTimestamp();
    }

    private function storeStatus(array $payload): void
    {
        $current = json_decode((string) Setting::get('backup.database_gdrive.status', '{}'), true);
        if (!is_array($current)) {
            $current = [];
        }

        $status = array_merge($current, $payload, [
            'updated_at' => now()->toDateTimeString(),
        ]);

        Setting::set('backup.database_gdrive.status', json_encode($status, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = (int) floor(log($bytes, 1024));
        $power = max(0, min($power, count($units) - 1));

        return number_format($bytes / (1024 ** $power), 2, '.', '') . ' ' . $units[$power];
    }
}
