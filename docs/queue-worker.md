# Queue worker

`SyncMercadoPagoDonationsJob` and legacy Bunny scan jobs are dispatched into the Redis queue, so a long-lived worker must process that queue in order to reflect new donations on the dashboard (`donations_total_year` cache is refreshed when the job writes new records).

## Running locally

1. Start the helper script to process a single job batch and exit, which is useful for quick verification:

```bash
scripts/queue-worker.sh
```

It simply runs `php artisan queue:work redis --queue="${REDIS_QUEUE:-default},bunny" --sleep=3 --tries=3 --timeout=3600`, so it can sit behind a process monitor. The `bunny` queue remains in the list only to drain older jobs that may already have been dispatched there.

## Recommended production deployment

Wrap the same script in a process manager (systemd, supervisor, Docker health check) so the command restarts automatically:

- systemd example:
  ```ini
  [Unit]
  Description=NPShop queue worker
  After=network.target

  [Service]
  WorkingDirectory=/var/www/npshop
  ExecStart=/var/www/npshop/scripts/queue-worker.sh
  Restart=always
  User=www-data
  ```

- Supervisor example:
  ```ini
  [program:npshop-queue]
  command=/var/www/npshop/scripts/queue-worker.sh
  directory=/var/www/npshop
  autostart=true
  autorestart=true
  ```

With either approach, the job queue is processed continuously, keeping the Mercado Pago donations total in sync.
