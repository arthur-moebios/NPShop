<?php

namespace App\Console;

use App\Console\Commands\BackfillMercadoPagoDonations;
use App\Console\Commands\AssignAdminGovernanceRole;
use App\Console\Commands\AuditAffiliateLinksCommand;
use App\Console\Commands\BackupDatabaseToGoogleDrive;
use App\Console\Commands\CleanupTorrentTmpCommand;
use App\Console\Commands\ImportEdizonModules;
use App\Console\Commands\MonitorSwitchCheatSourcesCommand;
use App\Console\Commands\SanitizeMercadoLivreAffiliateLinksCommand;
use App\Console\Commands\SanitizeCheatsCommand;
use App\Console\Commands\ReconcileDonationsCommand;
use App\Console\Commands\SoftDeletePhantomUsers;
use App\Console\Commands\SyncAdminGovernancePermissions;
use App\Console\Commands\SyncAdminGovernanceRoles;
use App\Console\Commands\SyncSwitchCheatsDbCommand;
use App\Console\Commands\SyncMarketplaceOffers;
use App\Console\Commands\SyncTitledbVersionsCommand;
use App\Console\Commands\TorrentMonitorCommand;
use App\Console\Commands\TorrentProcessCompletedCommand;
use App\Jobs\AuditOriginalGameLinksJob;
use App\Jobs\CheckStorageFilesJob;
use App\Jobs\SendDiscordGameBatchJob;
use App\Jobs\RefreshInfraStorageStatsJob;
use App\Jobs\ReconcileB2CatalogMirrorJob;
use App\Jobs\SyncMercadoPagoDonationsJob;
use App\Jobs\Torrents\MonitorTorrentsJob;
use App\Jobs\ValidateBrokenGamesJob;
use App\Services\Storage\Dto\StorageFile;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        BackfillMercadoPagoDonations::class,
        AssignAdminGovernanceRole::class,
        AuditAffiliateLinksCommand::class,
        BackupDatabaseToGoogleDrive::class,
        CleanupTorrentTmpCommand::class,
        SyncAdminGovernancePermissions::class,
        SyncAdminGovernanceRoles::class,
        \App\Console\Commands\TinfoilRefreshTitle::class,
        ImportEdizonModules::class,
        MonitorSwitchCheatSourcesCommand::class,
        SanitizeMercadoLivreAffiliateLinksCommand::class,
        SanitizeCheatsCommand::class,
        ReconcileDonationsCommand::class,
        SoftDeletePhantomUsers::class,
        SyncSwitchCheatsDbCommand::class,
        SyncMarketplaceOffers::class,
        SyncTitledbVersionsCommand::class,
        TorrentMonitorCommand::class,
        TorrentProcessCompletedCommand::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param \Illuminate\Console\Scheduling\Schedule $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command(sprintf(
            'donations:sync --from=%s --to=%s --limit=50 --max-pages=3',
            now()->subDays(2)->toDateString(),
            now()->toDateString()
        ))
            ->everyFiveMinutes()
            ->withoutOverlapping(10)
            ->onOneServer();

        $schedule->job(new SendDiscordGameBatchJob)
            ->everyMinute()
            ->withoutOverlapping();

        $schedule->command('discord:sync-roles --chunk=150')
            ->everyTenMinutes()
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->command('storage:check --limit=25')
            ->dailyAt('03:30')
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->command('bandwidth:ensure-premium-quota')
            ->dailyAt('00:25')
            ->withoutOverlapping();

        $schedule->command('downloads:audit-missing-file-id --top=50')
            ->dailyAt('00:40')
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/scheduler.log'));

        $schedule->command('devices:notify-outdated-app --hours=24')
            ->everyTwoHours()
            ->withoutOverlapping()
            ->appendOutputTo(storage_path('logs/scheduler.log'));

        $schedule->command('premium:campaign-notifications')
            ->everyTenMinutes()
            ->withoutOverlapping();

        $schedule->command('donations:reconcile --limit=100 --since-minutes=180')
            ->everyFiveMinutes()
            ->withoutOverlapping();

        // Mantem o monitoramento de torrents independente da fila Redis.
        $schedule->command('torrent:monitor')
            ->everyMinute()
            ->withoutOverlapping()
            ->runInBackground();

        $schedule->command('torrent:process-completed')
            ->everyMinute()
            ->withoutOverlapping()
            ->runInBackground();

        $schedule->command('torrent:cleanup-tmp --hours=3')
            ->hourly()
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->job(new AuditOriginalGameLinksJob())
            ->dailyAt('04:20')
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->command('switch-cheats:monitor')
            ->everySixHours()
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->job(new RefreshInfraStorageStatsJob(), 'high')
            ->everyThreeHours()
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->job(new ReconcileB2CatalogMirrorJob('full'), 'high')
            ->dailyAt('02:10')
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->job(new ReconcileB2CatalogMirrorJob('incremental'), 'high')
            ->everyThreeHours()
            ->withoutOverlapping()
            ->onOneServer();

        $schedule->command('titledb:sync-versions')
            ->everySixHours()
            ->withoutOverlapping()
            ->onOneServer();
    }


    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
