#!/usr/bin/env bash
# Día 1 de cada mes: analiza el mes anterior con Claude y manda el informe por Telegram.
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
export PATH="$HOME/.config/herd-lite/bin:$HOME/.local/bin:/usr/local/bin:/usr/bin:/bin:$PATH"
exec php artisan fin:analyze --previous --trigger=auto --notify
