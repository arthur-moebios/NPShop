<?php

namespace App\Console\Commands;

use App\Jobs\Torrents\TorrentCompletedJob;
use App\Models\Torrent;
use App\Services\Torrent\QbitClient;
use App\Services\Torrent\TorrentResourceGuard;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class TorrentProcessCompletedCommand extends Command
{
    protected $signature   = 'torrent:process-completed {--force : Ignora a guarda de recursos nesta execucao}';
    protected $description = 'Processa torrents concluídos (upload B2 + biblioteca), roda direto sem fila';

    public function handle(TorrentResourceGuard $resourceGuard): int
    {
        ini_set('memory_limit', $resourceGuard->processingMemoryLimit());

        $globalLock = Cache::lock('torrent:complete:processing:global', 7200);
        if (!$globalLock->get()) {
            $this->line('Outro processamento de torrent ja esta rodando, aguardando proxima janela.');
            return self::SUCCESS;
        }

        try {
            $maxPerRun = max(1, (int) env('TORRENT_PROCESS_MAX_PER_RUN', 1));
            $force = (bool) $this->option('force');
            $pending = Torrent::where('status', Torrent::STATUS_COMPLETED)
                ->orderBy('updated_at')
                ->limit($maxPerRun)
                ->get();

            if ($pending->isEmpty()) {
                return self::SUCCESS;
            }

            $guard = $force ? ['ok' => true] : $resourceGuard->check();
            if (!($guard['ok'] ?? false)) {
                $reason = (string) ($guard['reason'] ?? 'Aguardando recursos para processar torrent.');
                $this->warn($reason);
                Log::info('TorrentProcessCompletedCommand deferred by resource guard', [
                    'reason' => $reason,
                    'retry_seconds' => $resourceGuard->retrySeconds(),
                ]);
                return self::SUCCESS;
            }

            foreach ($pending as $torrent) {
                $lockKey = 'torrent:complete:processing:' . $torrent->id;

                // Só processa se não há outra instância rodando para este torrent.
                $lock = Cache::lock($lockKey, 7200);
                if (!$lock->get()) {
                    $this->line("torrent:{$torrent->id} ja esta sendo processado, pulando.");
                    continue;
                }

                $this->info("Processando torrent:{$torrent->id} - {$torrent->name}");

                try {
                    (new TorrentCompletedJob($torrent->id))->handle(app(QbitClient::class));
                } catch (\Throwable $e) {
                    $this->error("Falha torrent:{$torrent->id} - " . $e->getMessage());
                    Log::error('TorrentProcessCompletedCommand: job falhou', [
                        'torrent_id' => $torrent->id,
                        'error'      => $e->getMessage(),
                    ]);
                } finally {
                    $lock->release();
                }
            }
        } finally {
            $globalLock->release();
        }

        return self::SUCCESS;
    }
}
