#!/usr/bin/env bash
# Arranque de Finanzas: corre una vez al prender la máquina (finanzas-startup.service).
# Levanta back (8020) y front (5174), espera a que respondan, reintenta si no, y avisa por Telegram.
# También se puede correr a mano en cualquier momento: bash scripts/startup.sh
set -uo pipefail
export XDG_RUNTIME_DIR="${XDG_RUNTIME_DIR:-/run/user/$(id -u)}"
PHP="${PHP_BIN:-$(command -v php)}"

code() { curl -s -o /dev/null -m 10 -w "%{http_code}" "$1" 2>/dev/null; }
# Avisos por tu bot de Telegram (si está configurado).
notify() { (cd "$(dirname "$0")/.." && "$PHP" artisan fin:telegram-send "$1" >/dev/null 2>&1) || true; echo "$1"; }

# Espera hasta $2 segundos a que la URL dé 200.
wait_ok() {
  local url="$1" limit="$2" waited=0
  while (( waited < limit )); do
    [[ "$(code "$url")" == "200" ]] && return 0
    sleep 5; waited=$((waited + 5))
  done
  return 1
}

# servicio | nombre | URL de salud
bring_up() {
  local unit="$1" name="$2" url="$3"
  systemctl --user start "$unit"
  wait_ok "$url" 60 && return 0
  # Segundo intento: reinicio completo.
  echo "$(date -Is) $name no respondió; reiniciando $unit"
  systemctl --user restart "$unit"
  wait_ok "$url" 90 && return 0
  return 1
}

failed=()
bring_up finanzas-back.service "backend" "http://127.0.0.1:8020/up" || failed+=("backend")
# Pasa por el proxy de Vite: comprueba front, proxy y token de un jalón.
bring_up finanzas-front.service "front" "http://127.0.0.1:5174/api/v1/summary" || failed+=("front")

if (( ${#failed[@]} == 0 )); then
  echo "$(date -Is) Finanzas arriba"
  notify "🟢 Finanzas arrancó: backend y front responden."
else
  notify "🚨 Finanzas no arrancó bien: ${failed[*]} no responde. Revisa: journalctl --user -u finanzas-back -u finanzas-front -n 50"
  exit 1
fi
