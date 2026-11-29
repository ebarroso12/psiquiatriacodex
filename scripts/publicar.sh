#!/usr/bin/env bash
# Publica a Academia no Traefik somente se o DNS já apontar para o servidor.
# uso: publicar.sh IPV4_PUBLICO_DO_SERVIDOR
set -euo pipefail
cd "$(dirname "$0")/../deploy"
ip=${1:?uso: publicar.sh IPV4_PUBLICO_DO_SERVIDOR}
dir=${TRAEFIK_DIR:-/etc/easypanel/traefik/config}
destino="$dir/academia.yaml"
val() { grep -E "^$1=" .env | head -1 | cut -d= -f2-; }
dominio=$(val MOODLE_WWWROOT | sed -E 's#^https://##; s#/.*##')
upstream="$(val BIND_ADDR):$(val BIND_PORT)"

# Sem DNS correto a emissão do certificado falha e consome o limite de tentativas.
for servidor in https://dns.google/resolve https://cloudflare-dns.com/dns-query; do
  a=$(curl -sS -m 15 -H 'accept: application/dns-json' "$servidor?name=$dominio&type=A")
  grep -q "\"data\":\"$ip\"" <<<"$a" || { echo "DNS ainda não aponta para o servidor ($servidor)."; exit 2; }
  aaaa=$(curl -sS -m 15 -H 'accept: application/dns-json' "$servidor?name=$dominio&type=AAAA")
  if grep -qE '"type": ?28' <<<"$(sed 's/"Question":\[[^]]*\]//' <<<"$aaaa")"; then
    echo "Existe registro AAAA para o subdomínio. Conferir antes de publicar."; exit 2
  fi
done
curl -sS -m 20 -o /dev/null -H "Host: $dominio" "http://$upstream/login/index.php" || { echo "Moodle inacessível em $upstream"; exit 3; }
[ ! -e "$destino" ] || { echo "Rota já existe: $destino"; exit 0; }
[ -d "$dir" ] || { echo "Diretório do proxy ausente: $dir"; exit 3; }

reverter() { rm -f -- "$destino"; echo "Publicação revertida: rota removida."; }
sed "s/__DOMINIO__/$dominio/g; s#__UPSTREAM__#$upstream#g" traefik-academia.yaml.example > "$destino"
trap reverter ERR INT TERM
chmod 644 "$destino"
for i in $(seq 1 36); do
  # Sem -k: só passa com certificado válido.
  codigo=$(curl -sS -m 10 -o /dev/null -w '%{http_code}' --resolve "$dominio:443:$ip" "https://$dominio/login/index.php" 2>/dev/null || true)
  [ "$codigo" = 200 ] && break
  sleep 5
done
if [ "${codigo:-}" != 200 ]; then reverter; echo "HTTPS não ficou válido."; exit 4; fi
r=$(curl -sS -m 10 -o /dev/null -w '%{http_code} %{redirect_url}' --resolve "$dominio:80:$ip" "http://$dominio/")
case $r in 30[18]\ https://*) ;; *) reverter; echo "Redirecionamento HTTP falhou: $r"; exit 4 ;; esac
trap - ERR INT TERM
echo "PUBLICADO https://$dominio"
