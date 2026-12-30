# Cakeku (Catat Keuangan Aku.)

Progressive Web App (PWA) mobile-native untuk pencatatan keuangan pribadi multi-user, dibangun dengan **Laravel + Rust (Axum) + Tailwind CSS + Alpine.js**.

## Struktur Monorepo
- `rust-engine/` — Microservice Rust Axum (`127.0.0.1:8081`) untuk agregasi periodik WIB (`Asia/Jakarta`), progress cicilan hutang, proyeksi target tabungan, dan parser kalimat transaksi Bahasa Indonesia.
- `web-app/` — Aplikasi web & PWA Laravel (`127.0.0.1:8000`) dengan autentikasi multi-user, RBAC privasi ketat, manajemen dompet, penyimpanan struk privat, dan brankas hutang berproteksi password.
- `dev.sh` — Skrip 1-perintah untuk membangun aset dan menjalankan `rust-engine` serta Laravel bersamaan.

## Cara Menjalankan
```bash
cd web-app
cp .env.example .env
composer install
npm install
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
cd ..
./dev.sh
```

## Akun Admin Awal
- **Username:** `admin-`
- **Password:** `hayamwuruk12`
