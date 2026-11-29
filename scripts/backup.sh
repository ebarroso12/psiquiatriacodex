#!/usr/bin/env bash
# Backup consistente: manutenção ligada, dump do banco, moodledata e configuração.
set -euo pipefail
cd "$(dirname "$0")/../deploy"
umask 077
base=${BACKUP_DIR:-/root/academia/backups}
keep=${BACKUP_KEEP:-7}
min_free_kb=${MIN_FREE_KB:-5242880}
mkdir -p "$base"
exec 9>/run/lock/academia-backup.lock
flock -n 9 || { echo "Backup em andamento"; exit 1; }
free=$(df -Pk "$base" | awk 'NR==2{print $4}')
[ "$free" -ge "$min_free_kb" ] || { echo "Espaço insuficiente para backup"; exit 1; }
dest="$base/$(date +%Y%m%d-%H%M%S)"
mkdir "$dest.parcial"
dc() { docker compose "$@"; }
manut() { dc exec -T --user www-data moodle php admin/cli/maintenance.php "$1" >/dev/null; }
trap 'manut --disable || echo "ATENÇÃO: desligar o modo de manutenção manualmente"' EXIT
manut --enable
dc exec -T db sh -c 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" mariadb-dump -uroot --single-transaction --routines --triggers academia' | gzip > "$dest.parcial/banco.sql.gz"
# climaintenance.html fica fora para o ambiente restaurado não nascer em manutenção.
dc exec -T moodle tar -C /var/moodledata --exclude=./cache --exclude=./localcache --exclude=./temp \
  --exclude=./sessions --exclude=./trashdir --exclude=./climaintenance.html -czf - . > "$dest.parcial/moodledata.tar.gz"
cp .env "$dest.parcial/env"
( cd "$dest.parcial" && sha256sum banco.sql.gz moodledata.tar.gz env > SHA256SUMS )
mv "$dest.parcial" "$dest"
# Retenção: apaga apenas diretórios completos com nome de data, além dos N mais recentes.
find "$base" -mindepth 1 -maxdepth 1 -type d -regex '.*/[0-9]\{8\}-[0-9]\{6\}' | sort -r | tail -n +"$((keep+1))" | xargs -r rm -rf --
echo "$dest"
