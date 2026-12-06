# Pertanian Jual

Marketplace hasil pertanian dengan komparasi harga petani dan pasar.

## Setup lokal

1. Jalankan Laragon dan aktifkan MySQL.
2. Salin `.env.example` menjadi `.env`, lalu isi `APP_KEY`, database, dan kunci Midtrans sandbox.
3. Jalankan:

```powershell
composer install
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan storage:link
npm install
npm run build
php artisan serve
```

Filament admin tersedia di `/admin` dan panel petani di `/petani`.

## Setup Rust

Salin `rust/.env.example` menjadi `rust/.env`, isi `DATABASE_URL`, `HARGA_PASAR_API_URL`, dan kunci bila diperlukan, lalu:

```powershell
cd rust
cargo run
```

## Test

```powershell
cd laravel
php artisan test

cd ..\rust
cargo test
```
