# BarberTime

Website booking dan manajemen antrean barbershop berbasis Software as a Service (SaaS).

Proyek dikembangkan untuk mata kuliah TPDB dan digunakan sebagai implementasi pendukung dokumentasi RPL. Data operasional dipisahkan berdasarkan gerai yang terkait dengan akun pengelola.

## Teknologi

- Laravel 12 dan PHP 8.2 atau lebih baru yang memenuhi kebutuhan Composer.
- React 19.
- Vite 6 dan Tailwind CSS 4.
- MySQL.
- Midtrans Sandbox untuk simulasi pembayaran.
- Mailtrap Email Sandbox untuk pengujian email.

Versi dependensi yang digunakan dicatat pada `composer.lock` dan `package-lock.json`.

## Fitur

| ID | Fitur |
|---|---|
| BT-001 | Registrasi dan Login Akun |
| BT-002 | Katalog Layanan Gerai |
| BT-003 | Pemilihan Tanggal dan Jam Kunjungan |
| BT-004 | Pengecekan Slot Jadwal Tersedia |
| BT-005 | Booking Layanan dan Kode Booking |
| BT-006 | Pembayaran Penuh melalui Midtrans Sandbox dan Nomor Antrean |
| BT-007 | Email Konfirmasi Booking melalui Mailtrap |
| BT-008 | Riwayat Booking Pelanggan |
| BT-009 | Login Owner/Admin Gerai |
| BT-010 | Dashboard Gerai |
| BT-011 | Manajemen Layanan Gerai |
| BT-012 | Manajemen Jadwal dan Slot Operasional Gerai |
| BT-013 | Manajemen Booking dan Status Antrean |
| BT-014 | Laporan Transaksi Harian dan Bulanan |
| BT-015 | Manajemen Profil Gerai |
| BT-016 | Aktivasi dan Perpanjangan Paket Gerai |
| BT-017 | Mendaftarkan Owner dan Gerai |

## Aturan Utama

- Booking sementara memiliki kode booking dan menahan kapasitas slot selama 15 menit.
- Nomor antrean belum diterbitkan saat booking sementara dibuat.
- Pembayaran dilakukan penuh sesuai total booking yang ditentukan server.
- Pembayaran diverifikasi melalui tombol **Periksa pembayaran**.
- Konfirmasi booking dan penerbitan nomor antrean mengikuti hasil verifikasi serta validitas booking dan slot.
- Pemeriksaan pembayaran berulang mempertahankan nomor antrean yang sudah diterbitkan.
- Pembatalan booking tidak otomatis melakukan pengembalian dana.
- Laporan transaksi booking tidak mencakup invoice langganan gerai.
- Jadwal kunjungan dan periode laporan menggunakan WIB (`Asia/Jakarta`).
- Paket gerai bernilai Rp99.000 untuk satu bulan kalender, sesuai konfigurasi aplikasi.

## Kebutuhan Lokal

- PHP dengan extension yang memenuhi `composer check-platform-reqs`.
- Composer 2.
- Node.js LTS yang kompatibel dengan Vite 6; Node.js 22 LTS dapat digunakan.
- npm.
- MySQL dan extension PHP `pdo_mysql`.
- Git.
- Laragon dapat digunakan pada Windows.
- Akun Midtrans Sandbox dan Mailtrap diperlukan untuk pengujian integrasi pembayaran dan email.

Perintah instalasi berikut ditulis untuk PowerShell pada Windows. Pada sistem lain, sesuaikan perintah penyalinan file dan gunakan `npm` sebagai pengganti `npm.cmd`.

## Instalasi Baru

Bagian ini digunakan untuk instalasi baru. Jangan menyalin `.env` atau menjalankan instalasi database pada proyek aktif yang sudah memiliki konfigurasi dan data.

### 1. Ambil proyek

```powershell
git clone https://github.com/RanggaPermana77/BarberTime_TPDB.git
cd BarberTime_TPDB
```

### 2. Buat konfigurasi lokal

Jika `.env` belum tersedia:

```powershell
Copy-Item .env.example .env
```

Isi konfigurasi database pada `.env` sesuai lingkungan lokal:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=barbertime_tpdb
DB_USERNAME=root
DB_PASSWORD=
```

Buat database kosong melalui phpMyAdmin atau klien MySQL. Nama database harus sama dengan `DB_DATABASE`.

Untuk pengujian instalasi ulang, gunakan database terpisah dari database pengembangan utama.

Isi juga `BARBERTIME_SEED_ADMIN_PASSWORD` dengan password pilihan sendiri, minimal 8 karakter. Jangan membagikan atau memasukkan password tersebut ke repository.

### 3. Pasang dependensi

Gunakan lockfile yang tersedia:

```powershell
composer install
npm.cmd ci
```

Jangan mengganti `composer install` dengan pembaruan seluruh dependensi hanya untuk menjalankan proyek.

### 4. Siapkan aplikasi dan database

Buat application key hanya untuk instalasi baru:

```powershell
php artisan key:generate
php artisan config:clear
```

Periksa koneksi database, kemudian jalankan:

```powershell
php artisan migrate
php artisan db:seed
```

Seeder membuat:

- Gerai bawaan dengan slug `barbertime`.
- Tujuh jadwal operasional bawaan, pukul 09.00–18.00 dengan kapasitas 1.
- Empat layanan contoh.
- Akun admin contoh pada environment `local` atau `testing`.

Akun admin contoh:

- Email: `admin@barbertime.test`.
- Password: nilai `BARBERTIME_SEED_ADMIN_PASSWORD` yang ditentukan sendiri pada `.env`.

Gerai bawaan belum memiliki paket aktif. Kondisi ini merupakan hasil awal seeder. Aktivasi paket dilakukan melalui alur langganan aplikasi.

Seeder tidak membuat akun admin contoh pada environment selain `local` dan `testing`.

### 5. Build dan jalankan

```powershell
npm.cmd run build
php artisan serve
```

Buka:

```text
http://127.0.0.1:8000
```

Untuk pengembangan dengan Vite, jalankan `npm.cmd run dev` pada terminal terpisah dan biarkan prosesnya berjalan bersama server Laravel.

## Midtrans Sandbox

Isi variabel berikut pada `.env` menggunakan kredensial Sandbox:

```dotenv
PAYMENT_DRIVER=midtrans
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
```

Nilai kosong di atas harus diisi pada konfigurasi lokal, bukan pada `.env.example`.

Endpoint pembayaran berada pada `config/barbertime.php` dan saat ini khusus Sandbox:

- Snap: `https://app.sandbox.midtrans.com/snap/v1/transactions`
- Status transaksi: `https://api.sandbox.midtrans.com/v2`

Konfigurasi proyek saat ini tidak menyediakan pergantian otomatis ke Midtrans Production.

Alur pengujian:

1. Buat invoice paket gerai atau booking pelanggan.
2. Buka pembayaran melalui aplikasi.
3. Selesaikan simulasi transaksi menggunakan simulator Sandbox sesuai metode pembayaran.
4. Kembali ke BarberTime.
5. Klik **Periksa pembayaran**.
6. Periksa hasil verifikasi dari backend.

Tidak diperlukan ngrok untuk alur pemeriksaan pembayaran manual ini.

## Email Pengembangan

Secara default, `.env.example` menggunakan:

```dotenv
MAIL_MAILER=log
```

Pada mode tersebut, isi email ditulis ke log aplikasi dan tidak dikirim ke inbox Mailtrap.

Untuk menguji email melalui Mailtrap Email Sandbox:

1. Buka inbox Sandbox pada Mailtrap.
2. Ambil konfigurasi dari SMTP Settings inbox tersebut.
3. Ubah `.env` menjadi `MAIL_MAILER=smtp`.
4. Isi `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, dan `MAIL_PASSWORD` sesuai konfigurasi yang diberikan.
5. Sesuaikan alamat serta nama pengirim.
6. Jalankan:

```powershell
php artisan config:clear
```

Jika server Laravel masih berjalan, hentikan lalu jalankan kembali.

Email konfirmasi booking dikirim langsung melalui `Mail::send()`. Implementasi saat ini tidak memerlukan queue worker untuk pengiriman tersebut.

Email yang gagal dikirim dicatat pada status email booking dan log aplikasi. Saat ini belum tersedia tugas terjadwal untuk mengulang pengiriman secara otomatis.

## Halaman Penting

| Halaman | Alamat |
|---|---|
| Beranda | `/` |
| Registrasi pelanggan | `/daftar` |
| Login | `/masuk` |
| Akun | `/akun` |
| Riwayat booking pelanggan | `/riwayat` |
| Pendaftaran owner dan gerai | `/daftar-gerai` |
| Langganan gerai | `/langganan` |
| Dashboard pengelola | `/admin` |
| Manajemen layanan | `/admin/layanan` |
| Manajemen jadwal | `/admin/jadwal` |
| Manajemen booking | `/admin/booking` |
| Laporan transaksi | `/admin/laporan` |
| Profil gerai | `/admin/profil-gerai` |
| Booking pada gerai tertentu | `/b/{slug}/booking` |
| Detail booking pelanggan | `/b/{slug}/booking/{id}` |

Tautan booking gerai dapat disalin dari halaman **Profil gerai**.

Pembuatan booking membutuhkan akun pelanggan. Fitur operasional pengelola mengikuti kepemilikan gerai dan status paket. Profil gerai tetap dapat diperbarui oleh pengelola ketika paket tidak aktif.

## Pengujian

Gunakan environment `local` atau `testing`.

Perintah verifikasi menggunakan data sementara yang dibatalkan melalui rollback. Jalankan satu per satu dan periksa hasil setiap perintah sebelum melanjutkan.

```powershell
php artisan barbertime:verify-database
php artisan barbertime:verify-slots
php artisan barbertime:verify-bookings
php artisan barbertime:verify-booking-payments
php artisan barbertime:verify-booking-history
php artisan barbertime:verify-booking-management
php artisan barbertime:verify-booking-isolation
php artisan barbertime:verify-dashboard
php artisan barbertime:verify-transaction-reports
php artisan barbertime:verify-shop-profile
```

Pengujian otomatis pembayaran memakai respons Midtrans tiruan. Pengujian koneksi Midtrans Sandbox, email, dan alur antarmuka tetap dilakukan melalui browser.

Periksa dependensi dan build:

```powershell
composer check-platform-reqs
composer audit
npm.cmd audit
npm.cmd run build
```

Hasil pengujian berlaku untuk versi kode, dependensi, dan lingkungan yang diperiksa. Catatan pelaksanaan tersedia di `docs/progress`.

## Struktur Utama

| Lokasi | Isi |
|---|---|
| `app/Http/Controllers` | Penanganan request dan respons aplikasi |
| `app/Http/Middleware` | Pemeriksaan akses dan konteks gerai |
| `app/Models` | Model dan relasi Eloquent |
| `app/Services` | Layanan pendukung aturan bisnis dan integrasi |
| `app/Mail` | Email konfirmasi |
| `app/Console/Commands` | Perintah verifikasi proyek |
| `config/barbertime.php` | Konfigurasi khusus BarberTime |
| `database/migrations` | Struktur database |
| `database/seeders` | Data awal |
| `resources/js/pages` | Halaman React |
| `resources/css` | Styling halaman |
| `resources/views/emails` | Template email |
| `routes/web.php` | Route API dan pemuatan aplikasi |
| `docs/progress` | Catatan progres implementasi dan pengujian |

## Catatan Konfigurasi dan Data

- `.env` berisi konfigurasi lokal dan tidak boleh dimasukkan ke Git.
- `.env.example` berisi contoh konfigurasi tanpa kredensial.
- Pertahankan application key pada instalasi yang sudah berjalan.
- Jangan menjalankan `migrate:fresh` pada database yang ingin dipertahankan.
- Jangan mengubah data pembayaran langsung untuk mensimulasikan keberhasilan integrasi.
- Simpan `composer.lock` dan `package-lock.json` di repository.
- Perintah `Verify...` merupakan alat pengujian, bukan pekerjaan yang perlu dijadwalkan.
- Saat ini belum ada tugas terjadwal yang didaftarkan pada scheduler aplikasi.
- Dokumentasi ini berfokus pada pengembangan dan pengujian lokal. Konfigurasi hosting diperiksa secara terpisah.