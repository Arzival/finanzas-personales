# Finanzas personales

App web para llevar tus finanzas personales **en tu propio servidor**: cuentas, movimientos, categorías, presupuestos por "bolsas", movimientos recurrentes, captura rápida por texto, **bot de Telegram** para registrar gastos desde el celular y, opcionalmente, un **análisis mensual con IA** (Claude Code).

Tus datos se quedan en una base SQLite en tu máquina. No hay nube de por medio.

- **Backend:** Laravel 13 (PHP 8.3+), SQLite. Carpeta `backend/`.
- **Frontend:** React 19 + Vite + TypeScript, instalable como app (PWA). Carpeta `frontend/`.

---

## Qué hace

- **Cuentas:** efectivo, débito, crédito, ahorro… con saldo y meta.
- **Movimientos:** gastos, ingresos y transferencias entre cuentas.
- **Captura rápida en lenguaje natural:** escribe `café 45`, `ayer gasolina 600 con crédito` o `ingreso 12000 nómina` y la app entiende monto, categoría, cuenta y fecha.
- **Bolsas (presupuestos agrupados):** topes mensuales que agrupan varias categorías sin perder el detalle.
- **Recurrentes:** renta, suscripciones o nómina que se registran solas (o como recordatorio).
- **Bot de Telegram (opcional):** registra movimientos, deshace el último y consulta tu saldo desde el celular.
- **Análisis con IA (opcional):** un informe del mes con hallazgos y recomendaciones, usando la CLI de Claude Code con tu sesión (sin API keys).
- **Modo demo:** datos de ejemplo para probar la app sin capturar nada.

---

## Requisitos

| Herramienta | Versión |
|---|---|
| PHP | 8.3 o superior, con las extensiones `pdo_sqlite`, `mbstring`, `openssl`, `curl` |
| Composer | 2.x |
| Node.js | 20 o superior (con npm) |
| Git | cualquiera reciente |

Opcional: una cuenta de Telegram (para el bot), [Claude Code](https://docs.claude.com/en/docs/claude-code) con sesión iniciada (para el análisis con IA) y [Tailscale](https://tailscale.com) (para abrirla desde tu celular sin exponerla a internet).

---

## Instalación rápida

```bash
git clone https://github.com/Arzival/finanzas-personales.git
cd finanzas-personales
```

### 1. Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed          # crea las tablas y las categorías base
```

Genera un token secreto y ponlo en `backend/.env` como `FINANZAS_TOKEN`:

```bash
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

Arranca el backend (solo escucha en tu máquina):

```bash
php artisan serve --host=127.0.0.1 --port=8020
```

### 2. Frontend

En otra terminal:

```bash
cd frontend
npm install
cp .env.example .env
```

En `frontend/.env`, pon en `FINANZAS_LOCAL_TOKEN` **exactamente el mismo token** que pusiste en `FINANZAS_TOKEN` del backend. Luego:

```bash
npm run dev -- --port 5174
```

Abre **http://localhost:5174**. Si quieres ver la app con datos, activa el modo demo desde la propia app.

---

## Configuración (`backend/.env`)

| Variable | Para qué |
|---|---|
| `FINANZAS_TOKEN` | **Obligatoria.** Token secreto que comparten backend y front. |
| `FINANZAS_CURRENCY` | Moneda (por defecto `MXN`). |
| `FINANZAS_OWNER_NAME` | Tu nombre, para el análisis con IA (opcional). |
| `FINANZAS_BUCKET_CASA`, `FINANZAS_BUCKET_SALIDAS`, `FINANZAS_BUCKET_DEUDAS` | Topes mensuales de las bolsas. Qué categorías entran en cada bolsa se ajusta en `backend/config/finanzas.php`. |
| `FINANZAS_TELEGRAM_ENABLED`, `FINANZAS_TELEGRAM_TOKEN`, `FINANZAS_TELEGRAM_CHAT_ID` | Bot de Telegram (ver abajo). |
| `FINANZAS_CLAUDE_PATH`, `FINANZAS_ANALYSIS_MODEL` | Análisis con IA (ver abajo). |
| `FINANZAS_FRONT_URL` | Dirección del front, para el link en los avisos de Telegram. |

`frontend/.env`: `FINANZAS_LOCAL_TOKEN` (el mismo token), `FINANZAS_API_TARGET` (dónde corre el backend), `VITE_OWNER_NAME` (tu nombre en el saludo) y `VITE_ALLOWED_HOSTS` (dominios permitidos si la publicas con Tailscale Serve u otro).

---

## Bot de Telegram (opcional)

1. En Telegram, háblale a **@BotFather**, manda `/newbot` y sigue los pasos. Te da un **token**.
2. Mándale cualquier mensaje a tu bot y abre `https://api.telegram.org/bot<TU_TOKEN>/getUpdates` en el navegador para ver tu **chat ID**.
3. En `backend/.env`:
   ```env
   FINANZAS_TELEGRAM_ENABLED=true
   FINANZAS_TELEGRAM_TOKEN=<token de BotFather>
   FINANZAS_TELEGRAM_CHAT_ID=<tu chat ID>
   ```
4. Deja corriendo el bot:
   ```bash
   php artisan fin:telegram-listen
   ```

El bot usa *long polling*: él le pregunta a Telegram si hay mensajes nuevos, así que **no necesitas abrir puertos ni tener dominio**. Solo responde al chat ID configurado; cualquier otro chat se ignora.

Ejemplos de mensajes: `café 45`, `ayer uber 120 con crédito`, `ingreso 12000 nómina`, `aparté 2000` (transferencia al ahorro), `deshacer`, `saldo`, `ayuda`.

---

## Análisis con IA (opcional)

Usa la CLI de **Claude Code** con tu propia sesión (`claude` y `/login`), sin API keys.

- Configura `FINANZAS_CLAUDE_PATH` si `claude` no está en tu `PATH`.
- Lánzalo desde la sección **Análisis** de la app, o por terminal:
  ```bash
  php artisan fin:analyze --previous            # analiza el mes anterior
  php artisan fin:analyze --previous --notify   # y manda el informe por Telegram
  ```

---

## Recurrentes

Para que los movimientos recurrentes se registren solos, corre una vez al día:

```bash
php artisan fin:run-recurring
```

(con cron, con un temporizador de systemd o con los scripts de abajo).

---

## Abrirla desde tu celular con Tailscale (opcional)

1. Instala Tailscale en tu servidor y en tu celular.
2. Arranca el front escuchando en todas las interfaces: `HOST=0.0.0.0 bash frontend/scripts/start-front.sh`.
3. Publícala por HTTPS **solo dentro de tu red de Tailscale**: `tailscale serve --bg --https=8443 http://127.0.0.1:5174`.
4. Agrega tu dominio de Tailscale a `VITE_ALLOWED_HOSTS` en `frontend/.env`.

Aunque el front escuche en todas las interfaces, **solo acepta conexiones de la propia máquina y de la red de Tailscale** (100.64.0.0/10); nadie más en tu wifi puede abrirla.

---

## Dejarla como servicio en Linux (opcional)

Con systemd de usuario:

```bash
bash backend/scripts/install-services.sh   # backend, bot, recurrentes diarios y análisis mensual
bash frontend/scripts/install-service.sh   # frontend
```

---

## Seguridad

- El backend escucha solo en `127.0.0.1` y **todas las rutas de la API piden el token** (`X-Finanzas-Token`).
- **El token nunca llega al navegador:** el servidor de Vite lo agrega al reenviar `/api` al backend, y además rechaza peticiones de otros sitios.
- **No subas a git** `backend/.env`, `frontend/.env` ni `backend/database/database.sqlite` (ya están en `.gitignore`).
- Si se filtra el token de tu bot, regéneralo en @BotFather.

---

## Pruebas

```bash
cd backend && php artisan test
cd frontend && npm run build
```

---

## Instrucciones para agentes de IA

Si eres un agente instalando esto para alguien:

1. Verifica `php -v` (8.3+), `composer -V` y `node -v` (20+). Si faltan, instálalos según el sistema operativo.
2. Sigue **Instalación rápida** al pie de la letra. El paso crítico es que `FINANZAS_TOKEN` (backend) y `FINANZAS_LOCAL_TOKEN` (frontend) tengan **el mismo valor**; genéralo tú con el comando indicado y **no lo muestres en la conversación**.
3. Comprueba que funciona: `curl -s -o /dev/null -w "%{http_code}" http://127.0.0.1:5174/api/v1/summary` debe dar `200`, y la misma ruta directo al backend sin token (`http://127.0.0.1:8020/api/v1/summary`) debe dar `403`.
4. Telegram, análisis con IA, Tailscale y servicios son **opcionales**: pregunta a la persona antes de configurarlos y pídele que ella cree el bot y te pase token y chat ID.
5. Nunca subas `.env` ni la base de datos a ningún repositorio.

---

## Licencia

MIT. Ver [LICENSE](LICENSE).
