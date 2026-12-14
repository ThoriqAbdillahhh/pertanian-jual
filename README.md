# PanenLangsung

Marketplace hasil pertanian dengan perbandingan harga petani dan harga pasar.

## Struktur

- `laravel/` — aplikasi Laravel, Filament, migrasi, dan test.
- `rust/` — ingestor harga pasar yang berjalan sebagai proses terpisah.
- Migrasi database hanya dikelola Laravel.

## Mulai lokal

Panduan setup Laragon/MySQL, konfigurasi `.env`, pembuatan akun admin, test, audit, serta jadwal harian Rust tersedia di [`laravel/README.md`](./laravel/README.md).

## Status integrasi

- Midtrans Snap dan ingestor harga nasional Bapanas sudah diimplementasikan; keduanya masih memerlukan konfigurasi dan verifikasi langsung di lingkungan Laragon.
- Harga Bapanas bersifat nasional dan endpoint-nya belum memiliki dokumentasi API publik. Harga manual admin tersedia sebagai fallback.
- Status “dana ditahan” saat ini hanya pencatatan aplikasi; escrow dan payout sungguhan belum terintegrasi.
- Proyek saat ini ditujukan untuk pengembangan lokal.

Rincian fitur, langkah berikutnya, dan batasan yang diketahui ada di [`STATUS_IMPLEMENTASI.md`](./STATUS_IMPLEMENTASI.md).
