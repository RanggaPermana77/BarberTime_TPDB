# Progres 34 — BT-008 Riwayat Booking Pelanggan

Tanggal: 20 Desember 2026

## Tujuan

Menampilkan riwayat booking milik pelanggan yang sedang login,
termasuk informasi gerai, layanan, jadwal kunjungan, kode booking,
nomor antrean, status booking, dan status pembayaran.

## Implementasi Backend

- Menambahkan BookingHistoryController.
- Menambahkan endpoint GET /api/bookings di dalam middleware
  shop dan auth.
- Membatasi penggunaan endpoint pada akun pelanggan.
- Menentukan pemilik riwayat dari akun yang sedang login.
- Menolak parameter user_id dan customer_id dari permintaan.
- Mengambil riwayat pelanggan pada berbagai gerai.
- Melepas global scope gerai secara sengaja dengan tetap
  menerapkan filter user_id dari akun yang login.
- Menampilkan sepuluh booking per halaman.
- Mengurutkan booking berdasarkan created_at terbaru,
  kemudian id terbesar sebagai pembeda.
- Mengambil nama layanan dari snapshot booking.
- Menyediakan tautan detail menggunakan gerai asal booking.
- Menampilkan riwayat meskipun paket gerai sudah tidak aktif.
- Membatasi respons daftar pada data yang diperlukan,
  tanpa token Snap.
- Menampilkan pending yang melewati batas pembayaran sebagai
  kedaluwarsa tanpa mengubah status database.

## Implementasi Antarmuka

- Menambahkan BookingHistory.jsx.
- Menambahkan booking-history.css.
- Menghubungkan halaman /riwayat melalui main.jsx.
- Menghubungkan menu Booking saya untuk akun pelanggan.
- Menampilkan kondisi riwayat kosong.
- Menampilkan pesan untuk pengunjung tanpa login.
- Menampilkan pembatasan halaman bagi akun pengelola.
- Menambahkan tombol Muat ulang.
- Menambahkan navigasi Sebelumnya dan Berikutnya.
- Menampilkan jadwal dalam WIB.
- Menghubungkan setiap kartu dengan detail booking.
- Mengembalikan penanganan route detail layanan
  /layanan/{id} yang belum terdapat pada main.jsx sebelumnya.
- Memperbaiki karakter tombol navigasi yang tidak terbaca.

## Endpoint

| Method | Endpoint | Fungsi |
| --- | --- | --- |
| GET | /api/bookings | Mengambil riwayat pelanggan yang login |
| GET | /api/bookings?page=2 | Mengambil halaman riwayat berikutnya |

Endpoint detail booking yang sudah tersedia tetap digunakan
melalui konteks gerai asal booking.

## Pengujian Manual

### Riwayat Berisi Booking

- Halaman menampilkan booking milik akun yang login.
- Informasi kartu sesuai dengan halaman detail.
- Kode booking, gerai, jadwal, total, dan nomor antrean cocok.
- Tombol Lihat detail booking membuka booking yang sesuai.
- Tombol Muat ulang berhasil memuat kembali daftar.
- Untuk riwayat satu halaman, kedua tombol pagination nonaktif.

### Tanpa Login

- Halaman menampilkan permintaan untuk masuk ke akun.
- Daftar booking tidak ditampilkan.
- GET /api/bookings menghasilkan HTTP 401.

### Riwayat Kosong

- Akun pelanggan yang belum pernah booking menampilkan
  informasi Belum ada booking.
- Tombol Buat booking tersedia.
- Booking pelanggan lain tidak ditampilkan.
- Muat ulang tetap menampilkan kondisi kosong.

### Pembatasan Parameter

- Parameter user_id ditolak dengan HTTP 422.
- Parameter customer_id ditolak dengan HTTP 422.
- Parameter tersebut tidak dapat digunakan untuk mengganti
  pemilik riwayat.

### Akun Pengelola

- Halaman menampilkan pesan Riwayat khusus akun pelanggan.
- Menu Booking saya tidak ditampilkan.
- GET /api/bookings menghasilkan HTTP 403.

Seluruh pengujian manual di atas memberikan hasil sesuai harapan.

## Pengujian Otomatis

Menambahkan perintah:

php artisan barbertime:verify-booking-history

Pengujian menggunakan dua pelanggan, dua gerai, dan booking
sementara untuk memeriksa:

- Total booking hanya menghitung milik pelanggan terkait.
- Halaman pertama berisi sepuluh booking.
- Halaman kedua berisi satu booking.
- Urutan terbaru sesuai dan tidak ada duplikasi antarahalaman.
- Booking pelanggan lain tidak masuk ke riwayat.
- Riwayat mencakup dua gerai untuk akun pelanggan yang sama.
- Riwayat gerai dengan paket tidak aktif tetap terlihat.
- Perubahan konteks gerai tidak mengganti pemilik riwayat.
- Pelanggan kedua hanya melihat booking sendiri.
- Tautan detail menggunakan gerai asal.
- Respons daftar tidak memuat snap_token, user_id,
  atau payment_events.
- Pending yang melewati batas waktu ditampilkan kedaluwarsa.
- Pembacaan riwayat tidak mengubah status booking di database.
- Snapshot tetap tampil setelah layanan diubah dan dihapus.
- Halaman nol dan halaman bukan angka ditolak.
- Parameter user_id dan customer_id ditolak.

Seluruh pemeriksaan otomatis berstatus LULUS.
Transaksi dibatalkan sehingga data sementara tidak disimpan.

## Build

Build frontend berhasil setelah memperbaiki penempatan kode:
kode React berada pada BookingHistory.jsx, sedangkan CSS
berada pada booking-history.css.

## Bukti Dokumentasi

- Tampilan riwayat pelanggan.
- Kecocokan kartu riwayat dengan detail booking.
- Tampilan riwayat kosong.
- Tampilan tanpa login.
- Hasil Console untuk HTTP 401, 403, dan 422.
- Hasil pengujian otomatis pada Terminal.

## Status dan Batas Pengujian

BT-008 telah diimplementasikan dan menjalani pengujian
yang dicatat di atas.

Pagination backend telah diuji menggunakan data sementara.
Perpindahan antarahalaman melalui tombol pada browser
belum diuji dengan akun yang memiliki lebih dari sepuluh booking.

Tampilan ukuran 390 × 844 telah diperiksa. Informasi booking
terbaca, halaman tidak melebar ke samping, dan tombol serta
menu navigasi dapat digunakan.

Riwayat bersifat hanya baca dan tidak mengubah pembayaran,
nomor antrean, atau status booking.