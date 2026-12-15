# Status Implementasi PanenLangsung

Dokumen ini merangkum fitur yang sudah ada, cara mengaktifkan integrasi harga, pekerjaan lanjutan, dan batasan yang belum selesai. Status diperbarui pada 14 Desember 2026.

## Ringkasan

Fitur inti aplikasi sudah dibuat dan tes otomatis lulus. Ingestor Bapanas berhasil menyimpan harga Beras Medium nasional ke database Laragon. Integrasi Snap sudah bisa membuat sesi pembayaran, tetapi belum diuji dengan akun sandbox proyek ini. Dana yang ditandai “ditahan” belum benar-benar disimpan sebagai escrow.

## Fokus ruang lingkup

- Sistem ini difokuskan untuk penjualan beras, bukan komoditas pertanian umum.
- Pemetaan harga otomatis yang sudah dikonfigurasi dan diverifikasi adalah **Beras Medium**, satuan `kg`, ID Bapanas `28`, dengan harga konsumen tingkat nasional.
- Jenis beras lain dapat ditambahkan bila tersedia sebagai komoditas terpisah di data Bapanas dan nama serta satuannya cocok. Jika tidak tersedia atau tidak cocok, gunakan input harga manual.
- Padi/gabah berbeda tahap pengolahan dari beras konsumen, jadi jangan bandingkan otomatis dengan harga Beras Medium.
- Catatan ini menetapkan fokus proyek, bukan pembatasan teknis. Aplikasi masih dapat menyimpan komoditas lain; nonaktifkan komoditas yang tidak digunakan melalui panel admin bila ingin menghilangkannya dari pilihan aplikasi.

## Yang sudah dibuat

### Aplikasi dan panel

- Autentikasi dan role pembeli, petani, serta admin.
- Pengajuan dan verifikasi kelompok tani.
- Katalog, filter, halaman detail produk, ulasan, dan perbandingan harga petani dengan harga pasar.
- Panel petani `/petani` untuk mengelola produk milik kelompoknya dan memantau pesanan masuk.
- Pembatasan akses produk/pesanan petani agar tidak dapat melihat atau mengubah data kelompok lain.
- Checkout untuk satu kelompok tani per pesanan, pilihan ekspedisi atau ambil sendiri, serta tarif kirim manual.
- Status pesanan, penandaan barang dikirim, konfirmasi penerimaan, dan auto-konfirmasi setelah masa yang dikonfigurasi.
- Notifikasi stok menipis kepada petani.
- Tiket bantuan, balasan, FAQ, serta halaman syarat dan kebijakan privasi.

### Harga pasar

- Admin dapat mengelola komoditas dan memasukkan harga manual dari `/admin/harga-pasars`.
- Ingestor Rust mengambil ringkasan harga konsumen nasional dari endpoint yang digunakan portal Panel Harga Pangan Bapanas:
  `https://api-panelhargav2.badanpangan.go.id/api/front/harga-pangan-informasi?level_harga_id=3`
- Ingestor menyimpan tanggal dari sumber, wilayah `Nasional`, dan sumber `Panel Harga Pangan Bapanas`.
- Data otomatis hanya disimpan bila ID, nama komoditas, satuan, dan harga positif cocok. Harga manual tidak dihapus.
- Harga wilayah kelompok tani diprioritaskan; jika tidak tersedia, aplikasi dapat memakai harga nasional.
- Katalog menampilkan sumber, wilayah, dan tanggal agar pembeli tahu dasar perbandingannya.

ID yang sudah diverifikasi untuk fokus saat ini: **Beras Medium = 28**. Gunakan hanya jika nama dan satuan komoditas di aplikasi memang cocok. Komoditas tanpa pemetaan yang tepat tetap dapat memakai harga manual.

### Pembayaran

- Checkout membuat sesi Midtrans Snap dan mengalihkan pembeli ke halaman pembayaran.
- Pembeli dapat mencoba kembali dari halaman pesanan jika sesi pembayaran gagal.
- Webhook memeriksa signature dan nilai transaksi, menangani notifikasi duplikat, serta mengurangi stok setelah status pembayaran diterima.
- Status pesanan memiliki pencatatan “dana ditahan” dan admin dapat mencatat penerusan dana.

Pencatatan status tersebut **bukan escrow atau transfer uang sungguhan**.

## Status pengujian

Validasi terakhir:

- Laravel: **35 tes lulus, 180 assertion**.
- Rust: **5 tes lulus**.
- Pint: lulus.
- `git diff --check`: lulus.

Tes tersebut mencakup alur aplikasi dan respons API tiruan/fixture. Ingestor juga sudah dijalankan terhadap MySQL Laragon: setelah mapping diperbaiki, harga Beras Medium nasional sebesar Rp13.723/kg bertanggal 14 Desember 2026 berhasil tersimpan dari Panel Harga Pangan Bapanas.

## Langkah berikutnya

### 1. Aktifkan ingestor harga di Laragon

1. Pastikan MySQL Laragon aktif dan database `pertanian` sudah dimigrasikan oleh Laravel.
2. Dari folder `rust/`, buat `rust/.env` dari `.env.example` **hanya jika belum ada**. Jangan menimpa `.env` yang sudah berisi konfigurasi lokal.
3. Isi `DATABASE_URL` agar mengarah ke database Laragon yang sama dengan Laravel. Endpoint Bapanas sudah memiliki nilai bawaan; API key tidak diperlukan.
4. Di `/admin/komoditas`, isi `kode_sumber_harga` dengan ID numerik Bapanas. Periksa nama dan satuannya terlebih dahulu. Mapping lokal yang terlihat saat ini adalah `Beras medium`, satuan `kg`, ID `28`; `Padi` tidak memiliki mapping dan hanya memakai harga manual.
5. Jalankan satu kali dari PowerShell:

   ```powershell
   Set-Location 'Q:\laragon\www\pertaniann\rust'
   cargo run
   ```

6. Periksa log proses, `/admin/harga-pasars`, dan katalog untuk memastikan harga serta tanggal tersimpan benar.
7. Jika berhasil, buat task harian di Windows Task Scheduler untuk menjalankan `cargo run --release` dengan **Start in** mengarah ke folder `rust/`.

### 2. Uji Midtrans sandbox

1. Isi `MIDTRANS_SERVER_KEY` di `laravel/.env` menggunakan kredensial sandbox dari akun Midtrans sendiri. Jangan mengirim atau memasukkan kunci ke Git.
2. Siapkan URL HTTPS yang dapat diakses dari internet, misalnya tunnel untuk server lokal Laragon.
3. Daftarkan URL notifikasi `/midtrans/notifikasi` pada konfigurasi Midtrans.
4. Buat transaksi uji, selesaikan pembayaran sandbox, lalu verifikasi webhook, status pesanan, stok, dan notifikasi.

Tanpa kredensial serta URL webhook yang dapat dijangkau, alur ini baru diuji dengan mock—belum end-to-end pada akun Midtrans.

### 3. Tentukan kebutuhan escrow

Konfirmasikan kepada dosen apakah pencatatan dana “ditahan” sudah cukup untuk demonstrasi. Jika rancangan mensyaratkan penahanan dan pencairan dana sungguhan, pilih penyedia pembayaran yang secara resmi mendukung alur marketplace tersebut, lalu konfirmasikan persyaratan akun dan kepatuhannya. Midtrans Snap biasa tidak otomatis menjadi escrow atau payout ke petani.

## Kekurangan dan batasan yang diketahui

- Endpoint Bapanas yang dipakai merupakan endpoint JSON pada aplikasi portal; belum ditemukan dokumentasi API publik atau jaminan stabilitasnya. Bentuk endpoint dapat berubah.
- Harga API adalah ringkasan tingkat konsumen **nasional**, bukan harga pasar lokal. Harga per wilayah dapat dimasukkan manual; jangan menyebut nilai nasional sebagai harga lokal.
- Bapanas hanya menyediakan komoditas tertentu. Jangan memetakan produk yang nama, tingkat olahan, atau satuannya berbeda. Untuk komoditas yang tidak cocok, gunakan sumber manual yang dicatat admin.
- Ingestor berhasil menyimpan harga Beras Medium nasional. Pastikan task harian berjalan dan periksa tanggal/sumber data secara berkala; harga manual lama tetap tersimpan sebagai riwayat atau fallback.
- Transaksi sandbox nyata belum diuji karena memerlukan kredensial dan webhook yang dapat dijangkau.
- Escrow/payout uang sungguhan belum dibuat.
- Aplikasi ditujukan untuk pengembangan lokal; deployment produksi, hardening server, dan uji penerimaan akhir masih perlu dilakukan bila aplikasi akan dipublikasikan.

## Referensi operasional

- Setup Laragon, Laravel, Midtrans, dan ingestor: [`laravel/README.md`](./laravel/README.md).
- Konfigurasi sumber harga Rust: [`rust/.env.example`](./rust/.env.example).
- Implementasi ingestor: [`rust/src/main.rs`](./rust/src/main.rs).
- Portal harga Bapanas: [Panel Harga Pangan](https://panelharga.badanpangan.go.id/).
- Endpoint harga konsumen nasional: [JSON Bapanas](https://api-panelhargav2.badanpangan.go.id/api/front/harga-pangan-informasi?level_harga_id=3).


