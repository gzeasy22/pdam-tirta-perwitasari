# Sistem Informasi PDAM Tirta Perwitasari Purworejo

Aplikasi layanan PDAM berbasis Laravel untuk pelanggan, petugas, dan administrator. Project ini menggunakan Laravel 13 dan PHP 8.3+.

## Fitur utama

### Pelanggan
- Cek dan pembayaran tagihan air melalui Midtrans Snap.
- Cetak kwitansi PDF.
- Pendaftaran pasang baru, cek status, dan pembayaran RAB.
- Pengajuan balik nama dengan validasi admin dan pembayaran online.
- Pengaduan pelanggan.
- Halaman informasi: berita, tarif air, PPID, profil, prestasi, FAQ, wilayah pelayanan, dan kontak.

### Admin dan petugas
- Role: `super_admin`, `kepala_cabang`, `kasir`, `petugas_meter`, `petugas_pemasangan`, dan `admin_berita`.
- Pembatasan data berdasarkan cabang dan rayon petugas.
- Pencatatan meter, pengelolaan tagihan, validasi pelanggan, input RAB, dan pelunasan manual.
- Pengelolaan tarif, berita, profil, galeri, prestasi, PPID, dan akun pegawai.
- Dokumen internal disajikan melalui route terautentikasi dan path file dibatasi ke direktori dokumen yang diizinkan.

## Teknologi

- PHP 8.3+
- Laravel 13
- Blade, Vite, Tailwind CSS 4
- SQLite (default `.env.example`) atau MySQL
- Midtrans Snap
- DomPDF dan Intervention Image

## Instalasi lokal

Prasyarat: PHP 8.3+, Composer, Node.js, dan ekstensi PHP yang dibutuhkan Laravel serta SQLite atau MySQL.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Atur `.env` sebelum migrasi:

```env
# Default project memakai SQLite. Untuk MySQL, ubah DB_CONNECTION dan isi DB_HOST,
# DB_PORT, DB_DATABASE, DB_USERNAME, serta DB_PASSWORD.
DB_CONNECTION=sqlite

# Wajib diganti dengan password kuat sebelum menjalankan seeder admin.
ADMIN_DEFAULT_PASSWORD=buat-password-kuat-minimal-12-karakter

# Isi kredensial Midtrans dari dashboard merchant.
MIDTRANS_SERVER_KEY=
MIDTRANS_SERVER_KEY_PASANG=
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_IS_SANITIZED=true
MIDTRANS_IS_3DS=true
```

Lanjutkan:

```bash
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`. Seeder membuat akun `admin@pdam.com` dengan username `admin`, role `super_admin`, dan password dari `ADMIN_DEFAULT_PASSWORD`.

> Untuk produksi: gunakan HTTPS, set `APP_DEBUG=false`, isi key Midtrans produksi yang benar, ganti password awal, dan pastikan backup database serta storage berjalan.

## Menjalankan development

```bash
composer run dev
```

## Struktur singkat

```text
app/Http/Controllers/   logika fitur pelanggan dan admin
app/Http/Middleware/    middleware role dan autentikasi
app/Models/             model Eloquent
config/                 konfigurasi aplikasi dan layanan
database/migrations/   skema database
resources/views/        halaman Blade
routes/web.php          rute aplikasi
```

## Catatan

- File `.env`, `vendor/`, dan `node_modules/` tidak disertakan.
- Jangan commit kredensial Midtrans atau password admin.
- `database/database.sqlite` pada arsip adalah salinan database proyek saat diunggah; buat backup sebelum menjalankan migrasi atau mengubah data.
