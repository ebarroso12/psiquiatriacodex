#!/usr/bin/env bash
# Cron do Moodle, sem sobreposição de execuções.
set -euo pipefail
cd "$(dirname "$0")/../deploy"
exec 9>/run/lock/academia-cron.lock
flock -n 9 || exit 0
docker compose exec -T --user www-data moodle php admin/cli/cron.php --keep-alive=0
