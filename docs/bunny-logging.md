# Bunny logging and accounting

Permanent log storage and real-time forwarding are now first-class inputs for the download-quota accounting pipeline. The existing `bunny:ingest-logs` command still polls Bunny's logging API every five minutes; the two additions below give you both daily archives for reconciling totals and an optional syslog stream (UDP/TCP/TLS) so you can monitor bytes as they happen.

## 1. Permanent log storage (verification)

1. In the Pull Zone > **Security > Logging** panel enable both **Logging** and **Permanent Storage**. Choose an Edge Storage zone dedicated to logs (we recommend naming it `npshop-logs` and keeping it separated from the files zone).
2. The storage path Bunny writes to is `/pullzone-logs/<pullzone-name>/<YYYY>/<MM>/<dd>_<part-index>.gzip`. Records arrive after the zone uploads the previous day’s logs, split into `<part-index>` chunks of up to 10 million lines. The command below understands that structure and decompresses the `.gzip` chunks incrementally.
3. Our code exposes a read-only S3 disk named `bunny_logs` and the new `BUNNY_LOG_*` environment helpers so the Laravel app can reach that zone and parse the files safely.
4. Run `php artisan bunny:ingest-archive-logs` (or let the scheduler run it daily at 04:15) to download the previous day’s archives, parse each log line, and reconcile bytes for the relevant grants. The command shares the same accounting logic as the streaming ingestion but is intentionally marked as “verification only”; it writes to the same `bunny_log_cursors` table so repeated executions do not double-count.
5. Because this command reads the compressed files, you can also manually decompress them with `gunzip` for spot checks, but the automated task handles locking, header detection, and the quanta of bytes per grant.

## 2. Real-time log forwarding

1. Still in the **Security > Logging** panel, enable **Log Forwarding**, set the **Protocol** to **TCP (Encrypted)**, and point the **Syslog Endpoint** to this host and port so Bunny can push every request:
   - **Hostname:** `<server-public-ip>` (this server’s public IP; also acceptable: `example.com` once the relevant DNS records resolve to the same address)
   - **Port:** `1514`
   - **Token:** leave blank unless you configure the `BUNNY_LOG_FORWARDING_TOKEN` env var (not required right now)
2. Run `php artisan bunny:listen-forwarded-logs --protocol=tls --port=1514` under a process manager. The command listens on `tls://0.0.0.0:1514`, batches the incoming RFC 5424 records, parses the Bunny payload, and applies bytes to the grants using the same `BunnyLogAccountingService` that the archive command uses.
3. TLS mode requires a certificate/key on the listener host (configure `BUNNY_LOG_FORWARDING_TLS_CERT` and `BUNNY_LOG_FORWARDING_TLS_KEY` in `.env`). If needed, you can still use `--protocol=tcp` or `--protocol=udp` explicitly.

## Commands recap

| Command | Purpose |
| --- | --- |
| `php artisan bunny:ingest-logs` | Poll the Bunny logging API every five minutes (already scheduled). |
| `php artisan bunny:ingest-archive-logs` | Download the archived `.gzip` files from `bunny_logs` and tally bytes for verification (scheduled at 04:15). |
| `php artisan bunny:sync-permanent-logs` | Sync permanent archive lines into `bunny_forwarded_logs` as a fallback evidence trail (scheduled at 04:25). |
| `php artisan bunny:listen-forwarded-logs` | Accept syslog packets over UDP/TCP/TLS and apply them to grants in real time; run via supervisor/systemd. |

## Environment variables

Add or verify the following values in `.env` so Laravel can reach the new storage zone and log listener:

```dotenv
BUNNY_PULL_ZONE_NAME=npshop
BUNNY_LOG_STORAGE_ZONE=npshop-logs
BUNNY_LOG_STORAGE_ACCESS_KEY=<Edge-storage access key>
BUNNY_LOG_STORAGE_SECRET=<Edge-storage secret key>
BUNNY_LOG_STORAGE_REGION=br
BUNNY_LOG_STORAGE_ENDPOINT=https://br.storage.bunnycdn.com
BUNNY_LOG_FORWARDING_PROTOCOL=tls
BUNNY_LOG_FORWARDING_HOST=0.0.0.0
BUNNY_LOG_FORWARDING_PORT=1514
BUNNY_LOG_FORWARDING_TLS_CERT=/path/to/fullchain.pem
BUNNY_LOG_FORWARDING_TLS_KEY=/path/to/privkey.pem
```

If you use a separate log storage bucket, update `BUNNY_LOG_STORAGE_ZONE` and the access key/secret to match that zone. The new `bunny_logs` disk in `config/filesystems.php` will pick these values up automatically; no other code changes are required.

## Panel configuration checklist

1. **Edge Storage zone**: create or pick a dedicated zone (e.g., `npshop-logs`) and assign it to the Pull Zone’s Permanent Storage section. The ingestion command reads from this zone, so make sure the zone credentials are in the `.env`.
2. **Log Forwarding**: set the TCP (Encrypted) endpoint to this machine (`<server-public-ip>:1514`). Keep the port open in your firewall so Bunny can reach the listener.
3. **Monitor both flows**: the archived logs run once per night; the forwarded logs are real-time. Our usage accounting merges them through the shared `BunnyLogAccountingService`, so you can treat the archive command as a reconciliation mechanism rather than a primary source.

## Fallback sync mode

If Bunny log forwarding is temporarily unavailable, run:

```bash
php artisan bunny:sync-permanent-logs --days=2
```

This command reads archive files from Permanent Storage and writes parsed rows into `bunny_forwarded_logs` using a dedicated cursor table (`bunny_archive_sync_cursors`) so repeated runs do not duplicate lines.
It follows Bunny's chunk naming and order (`dd_1.gzip`, `dd_2.gzip`, ...), under:
`/pullzone-logs/<pullzone-name>/<YYYY>/<MM>/<dd>_<part-index>.gzip`.

If you also want the sync command to apply quota accounting directly (in addition to archive ingest), append:

```bash
php artisan bunny:sync-permanent-logs --days=2 --account
```

If your environment cannot list Bunny logs via S3-compatible adapter, you can sync from local exported `.gzip` files:

```bash
php artisan bunny:sync-permanent-logs --source=local --local-path=/path/to/permanent-log-root --days=2
```

Or keep `--source=auto` and set:

```dotenv
BUNNY_LOG_ARCHIVE_LOCAL_PATH=/path/to/permanent-log-root
```

If your storage adapter sees the logs under an extra folder prefix (for example
`/npshop/pullzone-logs/...`), set:

```dotenv
BUNNY_LOG_ARCHIVE_STORAGE_PREFIX=npshop
```

## Nightly fallback + reconciliation policy

1. `bandwidth:fallback-account` can mark a grant as accounted when:
   - enough time has elapsed for the expected size at the configured maximum throughput (default `20 Mbps`);
   - no newer grant exists for the same user/file.
   - when no truth source is available yet, it applies only a fraction of expected bytes (default `35%`), not full expected size.
2. `bandwidth:reconcile-with-logs` runs nightly and overwrites fallback-accounted grants with real bytes from `bunny_forwarded_logs` whenever log evidence exists.
3. This keeps fallback practical for operational continuity while ensuring Bunny logs remain the final source of truth.
