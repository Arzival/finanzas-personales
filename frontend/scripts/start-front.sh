#!/usr/bin/env bash
set -euo pipefail
PROJECT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$PROJECT_DIR"
if [[ ! -f node_modules/vite/bin/vite.js ]]; then
  npm ci
fi
# HOST=0.0.0.0 permite abrirlo desde tu teléfono por Tailscale; el servidor igual solo acepta esta máquina y tu red de Tailscale.
exec node node_modules/vite/bin/vite.js --host "${HOST:-127.0.0.1}" --port 5174 --strictPort
