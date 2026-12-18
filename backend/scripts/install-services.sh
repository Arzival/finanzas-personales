#!/usr/bin/env bash
# Opcional (Linux con systemd): instala el backend, el bot de Telegram y los temporizadores como servicios de usuario.
set -euo pipefail
PHP_BIN="${PHP_BIN:-$(command -v php)}"
PROJECT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
SERVICE_DIR="${XDG_CONFIG_HOME:-$HOME/.config}/systemd/user"
mkdir -p "$SERVICE_DIR"
cat > "$SERVICE_DIR/finanzas-back.service" <<UNIT
[Unit]
Description=Finanzas backend (Laravel) en 127.0.0.1:8020
After=network-online.target

[Service]
Type=simple
WorkingDirectory=$PROJECT_DIR
ExecStart=/usr/bin/bash $PROJECT_DIR/scripts/start-backend.sh
Restart=always
RestartSec=5

[Install]
WantedBy=default.target
UNIT
cat > "$SERVICE_DIR/finanzas-telegram.service" <<UNIT
[Unit]
Description=Finanzas: bot de Telegram escuchando
After=network-online.target

[Service]
WorkingDirectory=$PROJECT_DIR
ExecStart=$PHP_BIN $PROJECT_DIR/artisan fin:telegram-listen
Restart=always
RestartSec=5

[Install]
WantedBy=default.target
UNIT
cat > "$SERVICE_DIR/finanzas-startup.service" <<UNIT
[Unit]
Description=Finanzas: al prender, levanta back y front y avisa por Telegram
After=network-online.target
Wants=network-online.target

[Service]
Type=oneshot
ExecStartPre=/usr/bin/sleep 20
ExecStart=/usr/bin/bash $PROJECT_DIR/scripts/startup.sh
TimeoutStartSec=600

[Install]
WantedBy=default.target
UNIT
cat > "$SERVICE_DIR/finanzas-analysis.service" <<UNIT
[Unit]
Description=Finanzas: análisis IA del mes anterior con informe por Telegram

[Service]
Type=oneshot
WorkingDirectory=$PROJECT_DIR
ExecStart=/usr/bin/bash $PROJECT_DIR/scripts/run-analysis.sh
TimeoutStartSec=1200
UNIT
cat > "$SERVICE_DIR/finanzas-analysis.timer" <<UNIT
[Unit]
Description=Finanzas: el día 1 de cada mes a las 09:00 analiza el mes anterior

[Timer]
OnCalendar=*-*-01 09:00:00
Persistent=true
RandomizedDelaySec=5min

[Install]
WantedBy=timers.target
UNIT
cat > "$SERVICE_DIR/finanzas-recurring.service" <<UNIT
[Unit]
Description=Finanzas: registra los movimientos recurrentes vencidos

[Service]
Type=oneshot
WorkingDirectory=$PROJECT_DIR
ExecStart=/usr/bin/bash $PROJECT_DIR/scripts/run-recurring.sh
UNIT
cat > "$SERVICE_DIR/finanzas-recurring.timer" <<UNIT
[Unit]
Description=Finanzas: cada día a las 06:00 genera los recurrentes

[Timer]
OnCalendar=*-*-* 06:00:00
Persistent=true

[Install]
WantedBy=timers.target
UNIT
systemctl --user daemon-reload
systemctl --user enable --now finanzas-telegram.service finanzas-back.service finanzas-recurring.timer finanzas-analysis.timer finanzas-startup.service
sleep 2
systemctl --user is-active finanzas-back.service
