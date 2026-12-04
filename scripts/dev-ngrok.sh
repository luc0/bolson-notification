#!/usr/bin/env bash
# Levanta todo lo local para probar desde el celu por ngrok:
#   1. Sail (app + base), si no está corriendo.
#   2. ngrok y APP_URL en el .env (scripts/switch-url.sh ngrok, que también registra el webhook de Telegram).
#   3. npm run watch: recompila public/build en cada cambio (el celu no llega al servidor de Vite).
#   4. Muestra la URL de ngrok para abrir desde el celu (y un QR si está instalado qrencode: brew install qrencode).
# Con Ctrl+C vuelve APP_URL a http://localhost y apaga ngrok.
#
#   ./scripts/dev-ngrok.sh   (o npm run ngrok)
set -euo pipefail

cd "$(dirname "$0")/.."

./vendor/bin/sail up -d --wait

[ -d node_modules ] || npm install

# A leftover public/hot points the page to a dead Vite dev server and it loads without styles.
rm -f public/hot

./scripts/switch-url.sh ngrok
url="$(grep '^APP_URL=' .env | cut -d= -f2-)"

show_url() {
    echo
    echo "📱 Entrá desde el celu: $url"
    command -v qrencode >/dev/null && qrencode -t ANSIUTF8 "$url"
    echo
}

trap 'kill "${watch_pid:-}" 2>/dev/null || true; ./scripts/switch-url.sh local' EXIT

# Watch in the background so the URL is shown again after the first build (vite's output pushes it up).
npm run watch &
watch_pid=$!
until [ -f public/build/manifest.json ] && [ public/build/manifest.json -nt .env ]; do
    kill -0 "$watch_pid" 2>/dev/null || exit 1
    sleep 1
done
show_url
wait "$watch_pid"
