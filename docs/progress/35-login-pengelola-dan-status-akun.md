# Progres 35 — BT-009 Login Owner/Admin Gerai

Tanggal: 20 Desember 2026

## Tujuan

Melengkapi login pengelola dengan pemeriksaan keaktifan akun,
keterkaitan gerai, dan pengarahan berdasarkan status paket gerai.

## Perubahan Database dan Model

- Menambahkan kolom users.is_active melalui migration.
- Nilai default is_active adalah true.
- Akun yang sudah tersedia tetap aktif setelah migration.
- Menambahkan cast boolean is_active pada model User.
- Tidak memasukkan is_active ke dalam fillable formulir akun.

Keaktifan akun berbeda dengan keaktifan paket gerai:
- users.is_active menentukan kelayakan penggunaan akun.
- shops.subscription_until menentukan masa berlaku paket gerai.

## Implementasi Login

Memperbarui AuthController untuk:

- Memeriksa email dan kata sandi.
- Menolak akun yang dinonaktifkan.
- Menolak peran selain customer dan admin.
- Memastikan pengelola terkait dengan gerai yang valid.
- Menentukan gerai berdasarkan shop_id akun.
- Mengarahkan pengelola dengan paket aktif ke /admin.
- Mengarahkan pengelola dengan paket tidak aktif ke /langganan.
- Meregenerasi sesi setelah login berhasil.
- Membersihkan sesi autentikasi jika pemeriksaan akun ditolak.
- Mengembalikan token CSRF terbaru setelah penolakan tersebut.
- Menyediakan redirect_to pada respons login dan pemeriksaan sesi.

## Pemeriksaan Sesi

Menambahkan EnsureActiveAccount pada kelompok route API.

Middleware memeriksa:

- Keaktifan akun.
- Peran akun.
- Keterkaitan gerai untuk pengelola.

Jika akun tidak lagi memenuhi ketentuan, autentikasi
dikeluarkan, sesi diinvalidasi, dan token CSRF diperbarui.

Paket gerai yang tidak aktif tidak menyebabkan akun
dikeluarkan, karena pengelola masih perlu mengakses
aktivasi atau perpanjangan paket.

Pembatasan fungsi operasional tetap diterapkan pada
controller pengelolaan gerai.

## Implementasi Antarmuka

Memperbarui AuthPage untuk:

- Menggunakan tujuan login pengelola dari backend.
- Memprioritaskan halaman langganan bagi paket tidak aktif,
  meskipun parameter next meminta halaman pengelolaan.
- Mempertahankan tujuan aman untuk pelanggan.
- Mencegah tujuan login pelanggan diarahkan ke halaman admin.
- Menampilkan tujuan lanjutan bagi akun yang sudah login.
- Menampilkan pesan penolakan akun pada formulir login.

## Pengujian Manual

### Pengelola dengan Paket Aktif

- Login menggunakan kredensial pengelola yang benar.
- Pengguna diarahkan ke /admin.

### Pengelola dengan Paket Tidak Aktif

- Akun pengguna tetap aktif.
- Login melalui /masuk?next=/admin/layanan.
- Pengguna diarahkan ke /langganan.
- Pemeriksaan sesi menghasilkan HTTP 200.
- redirect_to bernilai /langganan.
- Akses pengelolaan layanan menghasilkan HTTP 403.
- Akses pengelolaan jadwal menghasilkan HTTP 403.
- Pesan penolakan menjelaskan paket gerai tidak aktif.

### Akun Dinonaktifkan Saat Masih Login

- Akun pengujian tetap memiliki sesi login.
- is_active diubah sementara menjadi false.
- Permintaan berikutnya menghasilkan HTTP 401.
- Respons menyatakan akun dinonaktifkan dan user bernilai null.
- Sesi lama tidak dapat melanjutkan akses endpoint tersebut.

### Login Akun Dinonaktifkan

- Kredensial benar tidak memberikan akses jika is_active false.
- Formulir menampilkan pemberitahuan akun dinonaktifkan.
- Setelah akun diaktifkan kembali, login dari formulir yang
  sama dapat berhasil tanpa memuat ulang halaman.

### Pengelola Tanpa Gerai

- Akun pengujian dilepas sementara dari gerai.
- Login ditolak dengan pesan hubungan gerai tidak valid.
- Setelah shop_id dikembalikan, login dapat dilakukan kembali.

### Kredensial Tidak Sesuai

- Password salah ditolak.
- Pesan email atau kata sandi belum sesuai ditampilkan.
- Login dapat dilanjutkan setelah password diperbaiki.

### Pelanggan

- Pelanggan aktif login melalui /masuk?next=/riwayat.
- Pelanggan diarahkan ke halaman Booking saya.
- Riwayat yang ditampilkan tetap milik pelanggan tersebut.

Data akun pengujian dikembalikan setelah selesai:
is_active aktif dan shop_id sesuai nilai awal.

## Pemeriksaan Teknis

- Migration penambahan is_active berhasil dijalankan.
- Nilai is_active terbaca sebagai boolean pada model.
- Pemeriksaan sintaks PHP berhasil.
- Build frontend berhasil.
- Pengujian dilakukan melalui browser, Console, dan database.

## Bukti Dokumentasi

- Hasil migration dan pemeriksaan is_active.
- Pengarahan login pengelola dengan paket aktif.
- Pengarahan login pengelola dengan paket tidak aktif.
- Penolakan fungsi operasional gerai.
- Penolakan sesi akun yang dinonaktifkan.
- Penolakan login akun dinonaktifkan.
- Penolakan pengelola tanpa gerai.
- Keberhasilan login ulang setelah data dikembalikan.
- Pengarahan login pelanggan ke riwayat.

## Status dan Batas Pekerjaan

Alur BT-009 telah dilengkapi dan menjalani pengujian manual
yang dicatat di atas.

Pada tahap ini /admin masih menampilkan manajemen layanan.
Halaman dashboard dan ringkasan operasional belum dibuat;
pekerjaan tersebut dilanjutkan pada BT-010.

Belum dibuat antarmuka untuk mengaktifkan atau menonaktifkan
akun. Perubahan status akun pada pengujian dilakukan melalui
database secara terkontrol.

Tidak ada klaim pengujian otomatis untuk BT-009 pada catatan ini.