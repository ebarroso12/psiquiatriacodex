#!/usr/bin/env bash
set -u
echo '=== Sistema ==='; cat /etc/os-release
echo '=== Recursos ==='; free -h; df -h /; nproc
echo '=== Portas ==='; ss -lnt
echo '=== Serviços ==='; systemctl list-units --type=service --state=running --no-pager
echo '=== Docker ==='; if command -v docker >/dev/null; then docker compose version; docker ps --format '{{.Names}} {{.Ports}}'; fi
echo '=== DNS ==='; getent ahostsv4 psiquiatria.edsonbarrosojr.com.br || true
