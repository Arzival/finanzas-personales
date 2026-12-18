#!/usr/bin/env bash
# Instala el front de Finanzas como servicio de usuario (puerto 5174, servidor de Vite).
set -euo pipefail
PROJECT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
SERVICE_DIR="${XDG_CONFIG_HOME:-$HOME/.config}/systemd/user"
mkdir -p "$SERVICE_DIR"
cat > "$SERVICE_DIR/finanzas-front.service" <<UNIT
[Unit]
Description=Finanzas frontend (Vite) en 0.0.0.0:5174
After=finanzas-back.service

[Service]
Type=simple
WorkingDirectory=$PROJECT_DIR
Environment="PATH=/usr/local/bin:/usr/bin:/bin"
ExecStart=/usr/bin/bash $PROJECT_DIR/scripts/start-front.sh
Restart=always
RestartSec=5
TimeoutStopSec=15

[Install]
WantedBy=default.target
UNIT
systemctl --user daemon-reload
systemctl --user enable --now finanzas-front.service
systemctl --user status finanzas-front.service --no-pager | head -5
