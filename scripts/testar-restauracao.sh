#!/usr/bin/env bash
# Restaura o backup em destino isolado e confere contagens. Não toca na instância em uso.
set -euo pipefail
dir=${1:?uso: testar-restauracao.sh /caminho/do/backup}
cd "$dir"
sha256sum -c SHA256SUMS
nome=academia-restore-$$
tmp=$(mktemp -d)
limpar() { docker rm -fv "$nome" >/dev/null 2>&1 || true; rm -rf -- "$tmp"; }
trap limpar EXIT
docker run -d --name "$nome" --network none --memory 512m -e MARIADB_RANDOM_ROOT_PASSWORD=1 \
  -e MARIADB_DATABASE=academia -e MARIADB_USER=academia -e MARIADB_PASSWORD=teste-isolado mariadb:11.4 >/dev/null
for i in $(seq 1 60); do
  docker exec "$nome" healthcheck.sh --connect --innodb_initialized >/dev/null 2>&1 && break
  [ "$i" = 60 ] && { echo "Banco de teste não iniciou"; exit 1; }
  sleep 3
done
q() { docker exec -e MYSQL_PWD=teste-isolado "$nome" mariadb -uacademia -N academia -e "$1"; }
gunzip -c banco.sql.gz | docker exec -i -e MYSQL_PWD=teste-isolado "$nome" mariadb -uacademia academia
echo "tabelas=$(q "select count(*) from information_schema.tables where table_schema='academia'")"
echo "cursos=$(q "select count(*) from mdl_course where idnumber like 'ACAD-%'")"
echo "sessoes=$(q "select count(*) from mdl_course_modules where idnumber like 'ACAD-S%'")"
echo "usuarios=$(q "select count(*) from mdl_user where deleted=0")"
tar -xzf moodledata.tar.gz -C "$tmp"
echo "arquivos_moodledata=$(find "$tmp/filedir" -type f | wc -l)"
echo "RESTAURACAO_OK"
