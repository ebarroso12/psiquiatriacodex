#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
umask 077
command -v docker >/dev/null
docker compose version
if [[ -e .env || -e config.php ]]; then echo 'Configuração existente: não sobrescrever.'; exit 1; fi
if ss -H -lnt 'sport = :18083' | grep -q .; then echo 'Porta em uso'; exit 1; fi
db=$(openssl rand -hex 32)
root=$(openssl rand -hex 32)
printf 'DB_PASSWORD=%s\nDB_ROOT_PASSWORD=%s\n' "$db" "$root" > .env
sed "s/DB_SECRET_PLACEHOLDER/$db/" config.php.template > config.php
chmod 640 config.php
# O grupo 33 corresponde a www-data na imagem Debian PHP.
chgrp 33 config.php
docker compose config --quiet
echo 'Configuração criada. Revise antes de executar docker compose up -d --build.'
