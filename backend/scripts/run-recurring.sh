#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
export PATH="$HOME/.config/herd-lite/bin:$HOME/.local/bin:/usr/local/bin:/usr/bin:/bin:$PATH"
exec php artisan fin:run-recurring
