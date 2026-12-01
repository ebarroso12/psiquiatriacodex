#!/usr/bin/env bash
# Verificações pela web: acesso anônimo, login do aluno, conteúdo restrito e arquivos privados.
# uso: teste-http.sh URL_BASE [opções extras do curl]
# Ensaio antes do DNS: teste-http.sh http://ENDERECO:PORTA -H "Host: dominio"
set -uo pipefail
cd "$(dirname "$0")/../deploy"
base=${1:?uso: teste-http.sh URL_BASE [opções do curl]}
shift
publico=$(grep -E '^MOODLE_WWWROOT=' .env | cut -d= -f2-)
tmp=$(mktemp -d)
usuario="httpteste$(openssl rand -hex 4)"
senha="Aa1!$(openssl rand -hex 16)"
php_() { docker compose exec -T --user www-data moodle php "$@"; }
limpar() { php_ /opt/academia/cli/usuario_teste.php remover "$usuario"; rm -rf -- "$tmp"; }
trap limpar EXIT
falhas=0
ok() { if eval "$2"; then echo "OK     $1"; else echo "FALHA  $1"; falhas=$((falhas+1)); fi; }
# O cookie é "secure"; no ensaio por HTTP ele é reenviado manualmente.
sessao=""
pedir() {
  local caminho=$1; shift
  curl -sS -m 60 -D "$tmp/h" -o "$tmp/b" -w '%{http_code}' ${sessao:+-H "Cookie: $sessao"} "${extra[@]}" "$@" "$base$caminho"
}
guardar() { local c; c=$(grep -i '^set-cookie: MoodleSession' "$tmp/h" | tail -1 | sed -E 's/^[^:]*: *([^;]*).*/\1/' | tr -d '\r'); [ -n "$c" ] && sessao=$c; return 0; }
extra=("$@")

c=$(pedir /my/)
ok "anônimo é enviado ao login" '[[ $c == 30? ]] && grep -qi "^location:.*/login/" "$tmp/h"'
c=$(pedir /course/index.php)
ok "anônimo não lista cursos" '[[ $c == 30? ]]'
c=$(pedir /login/signup.php)
ok "cadastro público desativado" '! grep -q "name=\"username\"" "$tmp/b" || [[ $c != 200 ]]'
for p in /config.php.bak /.env /admin/cli/install.php /vendor/autoload.php /composer.json; do
  c=$(pedir "$p")
  ok "não expõe $p" '! grep -qE "DB_PASSWORD|\"require\"|ComposerAutoloader|CLI_SCRIPT" "$tmp/b"'
done
c=$(pedir /pluginfile.php/1/user/private/1/inexistente.txt)
ok "arquivo privado exige login" '[[ $c != 200 ]] || grep -qiE "login" "$tmp/b"'

printf '%s\n' "$senha" | php_ /opt/academia/cli/usuario_teste.php criar "$usuario"
sessao=""
c=$(pedir /login/index.php); guardar
token=$(grep -o 'name="logintoken" value="[^"]*"' "$tmp/b" | head -1 | sed -E 's/.*value="([^"]*)"/\1/')
ok "página de login em português" '[[ $c == 200 ]] && grep -qE "lang=\"pt(-br)?\"" "$tmp/b" && grep -q "Acessar" "$tmp/b"'
ok "página adaptada a celular" 'grep -q "name=\"viewport\"" "$tmp/b"'
ok "sem botão de visitante" '! grep -q "loginguest" "$tmp/b"'
c=$(pedir /login/index.php --data-urlencode "logintoken=$token" --data-urlencode "username=$usuario" --data-urlencode "password=errada"); guardar
ok "senha errada não entra" '! grep -qi "testsession" "$tmp/h"'
sessao=""; c=$(pedir /login/index.php); guardar
token=$(grep -o 'name="logintoken" value="[^"]*"' "$tmp/b" | head -1 | sed -E 's/.*value="([^"]*)"/\1/')
printf '%s' "$senha" > "$tmp/s"
c=$(pedir /login/index.php --data-urlencode "logintoken=$token" --data-urlencode "username=$usuario" --data-urlencode "password@$tmp/s"); guardar
ok "aluno autentica" '[[ $c == 30? ]] && grep -qi "testsession" "$tmp/h"'
c=$(pedir "/login/index.php?testsession=$(grep -oi 'testsession=[0-9]*' "$tmp/h" | head -1 | cut -d= -f2)"); guardar
c=$(pedir /my/courses.php -L)
[[ $c == 200 ]] || c=$(pedir / -L)
ok "aluno acessa o início" '[[ $c == 200 ]]'
ok "cursos em revisão não aparecem" '! grep -q "ACAD-D01" "$tmp/b"'
c=$(pedir /admin/search.php)
ok "aluno sem administração" '! grep -q "id=\"adminsearchquery\"" "$tmp/b"'
echo "endereço público configurado: $publico"
[ "$falhas" = 0 ] && echo HTTP_OK || { echo "$falhas falha(s)"; exit 1; }
