# Panduan Pengembangan Lokal

Panduan ini untuk menjalankan PanenLangsung di Windows menggunakan Laragon. Aplikasi Laravel mengelola seluruh skema database; ingestor Rust hanya membaca komoditas dan menulis harga pasar.

## Prasyarat

- Laragon dengan MySQL aktif.
- PHP 8.3 atau lebih baru; aktifkan ekstensi `pdo_mysql` untuk aplikasi dan `pdo_sqlite` serta `sqlite3` untuk test.
- Composer.
- Node.js dan npm yang kompatibel dengan Vite 8.
- Rust toolchain (`rustup`, `cargo`) jika akan menjalankan ingestor.

## Menyiapkan Laravel

Buat database kosong bernama `pertanian` melalui Laragon atau MySQL. Buka PowerShell di folder `laravel/`:

```powershell
Copy-Item .env.example .env
```

Ubah nilai berikut di `laravel/.env` agar sesuai dengan MySQL lokal Laragon. Contoh username `root` dan password kosong hanya cocok bila konfigurasi Laragon Anda memang demikian.

```dotenv
APP_NAME=PanenLangsung
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pertanian
DB_USERNAME=root
DB_PASSWORD=

FILESYSTEM_DISK=local
MAIL_MAILER=log
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
MIDTRANS_IS_PRODUCTION=false
```

`APP_DEBUG=true` hanya untuk mesin lokal. Jangan gunakan nilai tersebut di server publik. Isi `MIDTRANS_SERVER_KEY` dengan server key sandbox dari dashboard Midtrans untuk mengaktifkan Snap; jangan masukkan kredensial ke Git. Checkout akan membuat sesi Snap dan mengalihkan pembeli ke halaman pembayaran sandbox. Jika pembuatan sesi gagal, pesanan tetap tersimpan dan pembeli dapat mencoba lagi dari halaman detail pesanan.

Atur URL notifikasi pembayaran di dashboard Midtrans ke `https://<domain-yang-dapat-diakses>/midtrans/notifikasi`. Untuk pengujian lokal, server Laragon harus dapat dijangkau dari Midtrans melalui tunnel HTTPS. Webhook memverifikasi signature dan jumlah pembayaran sebelum mengubah status pesanan atau stok. Tanpa kredensial sandbox dan URL webhook yang dapat dijangkau, checkout tidak dapat diuji end-to-end.

`PESANAN_AUTO_KONFIRMASI_HARI` menentukan berapa hari setelah petani menandai pesanan dikirim, pesanan otomatis dianggap diterima. Nilai bawaan adalah 7 hari.

`STOK_MENIPIS_AMBANG` mengatur batas stok yang memicu peringatan database kepada pemilik kelompok tani saat pembayaran menurunkan stok melewati batas tersebut. Nilai bawaan adalah 5 unit; notifikasi tampil di panel `/petani`.

Lanjutkan instalasi dan migrasi:

```powershell
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`. Jika ingin hot reload aset, jalankan `npm run dev` di terminal kedua. `php artisan migrate --seed` membuat role, halaman hukum, dan data demo; jalankan seeder pada database kosong karena seeder demo bukan untuk dijalankan berulang kali.

### Akun panel

- Panel admin: `/admin`.
- Panel petani: `/petani`.
- Seeder menyediakan akun demo petani `petani@example.test` dengan password factory `password`. Ganti/hapus akun demo sebelum memakai data selain lokal.
- Seeder tidak membuat akun admin. Buat user Filament, lalu beri role admin:

```powershell
php artisan make:filament-user --panel=admin
php artisan tinker
```

Di Tinker, cari user berdasarkan email yang baru dibuat dan beri role:

```php
$user = App\Models\User::where('email', 'admin@example.test')->firstOrFail();
$user->assignRole('admin');
```

Ganti alamat contoh dengan email admin yang Anda masukkan. Keluar dari Tinker dengan `exit`.

## Menjalankan test dan audit

Jalankan perintah dari folder `laravel/`:

```powershell
php artisan test --compact
vendor/bin/pint --dirty --format agent
composer audit
```

PHPUnit memakai SQLite in-memory sesuai `phpunit.xml`, sehingga ekstensi `pdo_sqlite` dan `sqlite3` perlu aktif meskipun aplikasi lokal menggunakan MySQL.

## Menjalankan Rust price ingestor

Ingestor dijalankan satu kali lalu berhenti. Laravel tetap menjadi satu-satunya pemilik migration. Dari folder `rust/`:

```powershell
Copy-Item .env.example .env
```

Isi `rust/.env`:

```dotenv
DATABASE_URL=mysql://root:@127.0.0.1:3306/pertanian
BAPANAS_HARGA_API_URL=https://api-panelhargav2.badanpangan.go.id/api/front/harga-pangan-informasi
```

URL database mengikuti format MySQL. Jika username, password, atau nama database mengandung karakter khusus, encode karakter tersebut sesuai format URL. Untuk penggunaan yang lebih aman, buat akun database khusus dengan izin `SELECT` pada `komoditas` dan `INSERT`/`UPDATE` pada `harga_pasar`; jangan beri akses migration, penghapusan data, atau perubahan tabel.

Ingestor mengambil ringkasan harga konsumen **Nasional** dari Panel Harga Pangan Bapanas (`level_harga_id=3`) sekali per eksekusi. Endpoint data yang digunakan adalah `https://api-panelhargav2.badanpangan.go.id/api/front/harga-pangan-informasi?level_harga_id=3`. Sumber ini menyediakan JSON harga dan tanggal data, tetapi endpoint tersebut belum memiliki dokumentasi API publik; Bapanas dapat mengubahnya. Nilai `BAPANAS_HARGA_API_URL` dapat dikosongkan untuk memakai URL bawaan atau diubah bila alamat resmi berganti. Ingestor tidak memerlukan API key.

Setelah `rust/.env` diisi dan database MySQL dapat diakses:

```powershell
cargo run
```

Isi `kode_sumber_harga` pada komoditas dengan **ID numerik Bapanas** yang nama komoditas serta satuannya cocok. Daftar ID tersedia pada respons endpoint di atas. Ingestor hanya menyimpan harga positif dengan satuan yang cocok, menggunakan tanggal sumber, wilayah `Nasional`, dan sumber `Panel Harga Pangan Bapanas`. Komoditas tanpa pemetaan, tanpa harga, atau dengan satuan berbeda dilewati; harga lama dan input manual tidak dihapus.

Jika komoditas tidak tersedia di Bapanas atau perlu harga wilayah tertentu, admin dapat menambahkan harga melalui `/admin/harga-pasars`. Isi komoditas, tanggal, harga, wilayah, dan sumber; nilai manual tersimpan terpisah dari data Bapanas. Harga wilayah kelompok tani diprioritaskan daripada harga nasional saat keduanya tersedia. Halaman katalog menampilkan sumber, wilayah, dan tanggal harga pembanding.

### Jadwal harian Windows

Laravel perlu menjalankan scheduler untuk auto-konfirmasi pesanan:

1. Di Windows Task Scheduler, buat task yang berjalan setiap menit.
2. Pilih `php.exe` Laragon sebagai program, isi argumen `artisan schedule:run`.
3. Isi **Start in** dengan path absolut ke folder `laravel/`.
4. Verifikasi task dengan `php artisan schedule:list`; perintah `php artisan pesanan:auto-konfirmasi` dapat dijalankan manual untuk uji lokal.

Rust price ingestor berjalan sebagai task terpisah:

Untuk menjalankan sekali sehari, gunakan Windows Task Scheduler:

1. Buka **Task Scheduler** dan buat task dengan trigger harian.
2. Pada action **Start a program**, pilih `cargo.exe` (gunakan `where.exe cargo` untuk menemukan lokasinya).
3. Isi **Add arguments** dengan `run --release`.
4. Isi **Start in** dengan path absolut ke folder `rust/` di repo, agar `dotenvy` menemukan `rust/.env`.
5. Jalankan task dengan akun Windows yang dapat membaca `.env` dan mengakses MySQL lokal.

Ingestor dapat dijadwalkan sekali sehari. Karena endpoint Bapanas belum didokumentasikan sebagai API publik stabil, pantau log task dan gunakan input manual admin bila endpoint atau pemetaan komoditas berubah.

Untuk memeriksa dependensi Rust:

```powershell
cargo test
cargo audit
```

`cargo audit` adalah tool terpisah; pasang sekali dengan `cargo install cargo-audit --locked` bila belum tersedia.

## Batas integrasi saat ini

- Integrasi Snap sudah membuat sesi dan mengalihkan ke halaman sandbox, tetapi belum diverifikasi terhadap akun Midtrans proyek ini karena kredensial sandbox belum tersedia. Status `dibayar_ditahan` adalah status aplikasi; Midtrans Snap standar bukan layanan escrow dan tidak otomatis menahan atau meneruskan dana ke rekening petani.
- Ingestor Bapanas menggunakan endpoint JSON yang dipakai portal resmi Panel Harga Pangan, tetapi belum ada dokumentasi API publik atau jaminan stabilitas endpoint. Harga yang diambil adalah ringkasan nasional tingkat konsumen, bukan harga lokal kelompok tani. Harga manual admin tersedia sebagai fallback dan sumber/tanggal selalu ditampilkan.
- Proyek ini ditujukan untuk pengembangan lokal, bukan deployment produksi.
