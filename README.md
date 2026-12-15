# PanenLangsung

Marketplace hasil pascapanen dengan perbandingan harga petani dan harga pasar, difokuskan pada beras.

## Struktur

- `laravel/` — aplikasi Laravel, Filament, migrasi, dan test.
- `rust/` — ingestor harga pasar yang berjalan sebagai proses terpisah.
- Migrasi database hanya dikelola Laravel.

## Mulai lokal

Panduan setup Laragon/MySQL, konfigurasi `.env`, pembuatan akun admin, test, audit, serta jadwal harian Rust tersedia di [`laravel/README.md`](./laravel/README.md).

## Status integrasi

- Midtrans Snap sudah diimplementasikan dan perlu diuji dengan akun sandbox. Ingestor Bapanas sudah berhasil menyimpan harga Beras Medium nasional ke MySQL Laragon; ingestor perlu dijadwalkan agar data diperbarui rutin.
- Fokus ruang lingkup saat ini adalah beras; pemetaan harga otomatis yang sudah diverifikasi adalah Beras Medium.
- Harga Bapanas bersifat nasional dan endpoint-nya belum memiliki dokumentasi API publik. Harga manual admin tersedia sebagai fallback.
- Status “dana ditahan” saat ini hanya pencatatan aplikasi; escrow dan payout sungguhan belum terintegrasi.
- Proyek saat ini ditujukan untuk pengembangan lokal.

Rincian fitur, langkah berikutnya, dan batasan yang diketahui ada di [`STATUS_IMPLEMENTASI.md`](./STATUS_IMPLEMENTASI.md).
