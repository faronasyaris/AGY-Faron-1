#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

echo "Starting Cakeku (Catat Keuangan Aku.) stack..."

# Remove stale Vite hot file and compile fresh production assets for localhost & HTTPS tunnels
rm -f "$ROOT_DIR/web-app/public/hot"
(
    cd "$ROOT_DIR/web-app"
    npm run build
)

cleanup() {
    echo ""
    echo "Stopping Cakeku services..."
    kill 0 2>/dev/null || true
}
trap cleanup EXIT INT TERM

# 1. Start Rust Engine
echo "[1/2] Starting Rust Engine on 127.0.0.1:8081..."
(
    cd "$ROOT_DIR/rust-engine"
    RUST_ENGINE_ADDR="127.0.0.1:8081" cargo run --release
) &

# 2. Start Laravel Server
echo "[2/2] Starting Laravel Server on 127.0.0.1:8000..."
(
    cd "$ROOT_DIR/web-app"
    php artisan serve --host=127.0.0.1 --port=8000
) &

wait
