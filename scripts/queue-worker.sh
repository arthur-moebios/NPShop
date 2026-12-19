#!/usr/bin/env bash
set -euo pipefail

# breve helper that keeps queue:work running; wrap it in a service manager (supervisor/systemd)
cd "$(dirname "$0")/.."

php artisan queue:work redis \
  --queue="${REDIS_QUEUE:-default},bunny" \
  --sleep=3 \
  --tries=3 \
  --timeout=3600
