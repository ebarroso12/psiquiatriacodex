#!/usr/bin/env bash
# Instala o esquema, configura o Moodle e importa o currículo. Reexecutável.
set -euo pipefail
cd "$(dirname "$0")/../deploy"
umask 077
test -f .env || { echo "Falta deploy/.env"; exit 1; }
val() { grep -E "^$1=" .env | head -1 | cut -d= -f2-; }
dc() { docker compose "$@"; }
php_() { dc exec -T --user www-data moodle php "$@"; }
dc up -d --build --wait
if php_ admin/cli/cfg.php --name=version >/dev/null 2>&1; then
  echo "Banco já instalado."
else
  cred=${CRED_FILE:-/root/academia/admin-credenciais.txt}
  mkdir -p "$(dirname "$cred")"
  if [ ! -f "$cred" ]; then
    printf 'usuario=admin\nsenha=Aa1!%s\n' "$(openssl rand -hex 14)" > "$cred"
  fi
  senha=$(grep '^senha=' "$cred" | cut -d= -f2-)
  php_ admin/cli/install_database.php --agree-license --adminuser=admin --adminpass="$senha" \
    --adminemail="$(val ADMIN_EMAIL)" --fullname="Academia Digital de Psiquiatria" --shortname="Academia" \
    --summary="Formação continuada independente em psiquiatria."
fi
php_ /opt/academia/cli/configurar.php
php_ /opt/academia/cli/importar_curriculo.php
php_ /opt/academia/cli/importar_piloto.php
php_ /opt/academia/cli/importar_estrutura.php
php_ /opt/academia/cli/publicar_bibliografia.php
# Depois de importar o pacote de aulas: php_ /opt/academia/cli/ajustar_layout.php
# Com o pacote de aulas importado: php_ /opt/academia/cli/criar_simulados.php
# e depois: php_ /opt/academia/cli/preparar_tep.php
php_ /opt/academia/cli/aplicar_tema.php
php_ admin/cli/purge_caches.php
