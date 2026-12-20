# Progres 37 — BT-013 Manajemen Booking dan Status Antrean

Tanggal: 20 Desember 2026

## Tujuan

Menyediakan pengelolaan booking dan status pelayanan
bagi pengelola gerai, dengan mempertahankan ketentuan
pembayaran, nomor antrean, dan pemisahan data antar gerai.

## Implementasi Backend

Menambahkan ManajemenBookingController untuk:

- Menampilkan daftar booking berdasarkan tanggal kunjungan.
- Memfilter daftar berdasarkan status.
- Menampilkan sepuluh booking per halaman.
- Menampilkan detail pelanggan dan snapshot layanan.
- Menampilkan pembayaran dan maksimal dua puluh event
  pembayaran terbaru.
- Memeriksa kesesuaian nominal lokal dengan rincian booking.
- Menyediakan tindakan status sesuai kondisi booking.
- Mengubah status dengan lock gerai terlebih dahulu,
  kemudian lock booking.
- Memeriksa expected_status agar perubahan tidak diterapkan
  dari status yang sudah tidak sesuai.
- Menangani permintaan berulang tanpa perubahan tambahan.
- Membatasi operasi berdasarkan shop_id akun pengelola.
- Menolak perubahan field pembayaran dan nomor antrean
  melalui endpoint status.

## Status Booking dan Pelayanan

| Nilai | Arti |
| --- | --- |
| pending | Menunggu pembayaran |
| confirmed | Menunggu pelayanan setelah pembayaran tervalidasi |
| in_progress | Sedang dilayani |
| completed | Selesai |
| cancelled | Dibatalkan |
| expired | Kedaluwarsa |
| payment_review | Memerlukan peninjauan |

Status menggunakan kolom bookings.status yang sudah
bertipe VARCHAR, sehingga tidak memerlukan migration tambahan.

## Ketentuan Perubahan Status

- Pending yang belum kedaluwarsa dapat dibatalkan.
- Confirmed dapat mulai dilayani setelah jadwal dimulai,
  pembayaran lunas, nomor antrean tersedia, dan nominal sesuai.
- Confirmed dapat dibatalkan.
- In_progress dapat dikembalikan ke menunggu pelayanan,
  diselesaikan, atau dibatalkan sesuai validasi.
- Payment_review dapat dibatalkan, tetapi tidak dapat
  dikonfirmasi manual melalui endpoint status.
- Completed, cancelled, dan expired tidak memiliki
  tindakan perubahan lanjutan.
- Permintaan dengan target status yang sudah tercapai
  mengembalikan hasil tanpa perubahan tambahan.
- Perubahan pelayanan mempertahankan pembayaran,
  snapshot layanan, dan nomor antrean.

Pembatalan booking berbayar tidak menjalankan
pengembalian dana otomatis.

## Integrasi Kapasitas

Memperbarui SlotAvailabilityService:

- Menyatukan pencarian interval booking yang memakai kapasitas.
- Confirmed dan in_progress yang lunas tetap memakai kapasitas
  pada interval jadwalnya.
- Pending yang belum kedaluwarsa tetap menahan kapasitas.
- Completed, cancelled, expired, dan payment_review
  tidak memakai kapasitas.
- Booking selesai melepaskan sisa kapasitas intervalnya.
- Pemeriksaan kapasitas untuk verifikasi pembayaran
  memakai aturan interval yang sama.

Perhitungan masih berdasarkan interval jadwal booking.
Penyesuaian otomatis untuk pelayanan yang melewati akhir
jadwal belum tersedia.

## Integrasi Dashboard

- Menambahkan jumlah bookings_in_progress.
- Memisahkan menunggu pelayanan dan sedang dilayani.
- Antrean aktif mencakup confirmed dan in_progress
  yang lunas dan memiliki nomor antrean.
- Booking selesai dikeluarkan dari antrean aktif.
- Pembayaran untuk confirmed, in_progress, dan completed
  tetap masuk ringkasan sesuai tanggal paid_at.
- Menambahkan tautan Booking dan antrean serta tautan detail.

## Integrasi Verifikasi Pembayaran dan Email

- Verifikasi ulang mempertahankan status in_progress
  dan completed.
- Booking cancelled yang pembayarannya sudah tercatat
  tidak diaktifkan kembali oleh verifikasi berhasil.
- Nomor antrean dan waktu pembayaran tidak diterbitkan ulang.
- Email yang sudah memiliki email_sent_at tidak dikirim ulang.
- Percobaan ulang email yang sebelumnya gagal mendukung
  confirmed, in_progress, dan completed.
- Template email menampilkan status saat pengiriman.
- Perubahan pelayanan sendiri tidak memicu email baru.

## Implementasi Antarmuka

- Menambahkan ManajemenBooking.jsx.
- Menambahkan manajemen-booking.css.
- Menambahkan booking-status.js untuk label status bersama.
- Menambahkan halaman /admin/booking.
- Menambahkan halaman /admin/booking/{id}.
- Menampilkan filter tanggal dan status.
- Menampilkan detail pelanggan, layanan, dan pembayaran.
- Menampilkan tindakan yang disediakan backend.
- Meminta konfirmasi sebelum perubahan status.
- Menampilkan pesan konflik dan mengambil ulang detail
  ketika perubahan menghasilkan HTTP 409.
- Memperbarui label pada halaman pelanggan dan riwayat.
- Menampilkan pemberitahuan khusus booking dibatalkan.
- Mempertahankan nomor antrean sebagai catatan pada
  booking yang sudah selesai atau dibatalkan.

## Endpoint

| Method | Endpoint | Fungsi |
| --- | --- | --- |
| GET | /api/owner/bookings | Daftar booking gerai |
| GET | /api/owner/bookings/{bookingId} | Detail booking gerai |
| PATCH | /api/owner/bookings/{bookingId}/status | Perubahan status |

Ketiga endpoint dilindungi autentikasi, pemeriksaan akun,
peran pengelola, keterkaitan gerai, dan status paket.

## Pengujian Manual

### Alur Pelayanan

- Booking terkonfirmasi ditampilkan sebagai Menunggu pelayanan.
- Pengelola memulai pelayanan.
- Status berubah menjadi Sedang dilayani.
- Pelanggan melihat status yang sama.
- Pemeriksaan pembayaran tidak mengembalikan status ke menunggu.
- Pelayanan dapat dikembalikan ke menunggu.
- Pelayanan dapat dimulai kembali dan diselesaikan.
- Status Selesai tetap tersimpan setelah pemuatan ulang.
- Pembayaran tetap lunas dan nomor antrean tidak berubah.
- Booking selesai tidak menampilkan tindakan lanjutan.
- Dashboard memperbarui jumlah status dan antrean aktif.
- Pembayaran booking tetap terlihat menurut tanggal verifikasi.

### Penolakan Perubahan

- Booking selesai tidak dapat dimulai ulang.
- Booking selesai tidak dapat dibatalkan.
- Status tidak dikenal ditolak.
- Parameter payment_status ditolak.
- Permintaan selesai berulang tidak mengubah transaksi.
- Status, nominal, antrean, paid_at, dan penanda email
  tetap sesuai setelah pengujian penolakan.

### Pembatasan Akses HTTP

Daftar, detail, dan endpoint perubahan status diuji pada:

| Kondisi | Hasil |
| --- | --- |
| Tanpa login | HTTP 401 |
| Akun pelanggan | HTTP 403 |
| Pengelola dengan paket tidak aktif | HTTP 403 |

Respons penolakan tidak menampilkan data booking.

### Filter dan Tampilan

- Filter tanggal dan status berfungsi.
- Filter Selesai menampilkan booking yang telah diselesaikan.
- Filter Kedaluwarsa mencakup pending yang melewati batas waktu.
- Filter tanpa hasil menampilkan kondisi kosong.
- Tautan detail membuka booking yang sesuai.
- Ukuran 390 × 844 diperiksa.
- Informasi dan tindakan terbaca tanpa halaman melebar.
- Navigasi dan tombol Muat ulang berfungsi.

## Pengujian Otomatis

### Perubahan Status dan Integrasi

Perintah:

php artisan barbertime:verify-booking-management

Pemeriksaan mencakup:

- Kapasitas saat menunggu dan sedang dilayani.
- Memulai pelayanan setelah jadwal dimulai.
- Integrasi status berjalan dengan dashboard.
- Verifikasi pembayaran saat sedang dilayani dan selesai.
- Pengembalian status ke menunggu.
- Penolakan perubahan dari expected_status yang tidak sesuai.
- Penyelesaian pelayanan dan pelepasan kapasitas.
- Ketahanan nomor antrean serta catatan pembayaran.
- Penolakan memulai ulang booking selesai.
- Penolakan memulai sebelum jadwal.
- Penolakan pelayanan untuk booking belum lunas.
- Pembatalan unpaid dan pelepasan kapasitas.
- Pembatalan paid tanpa mengubah catatan pembayaran.
- Verifikasi ulang booking paid yang dibatalkan.
- Penolakan konfirmasi manual payment_review.
- Pembatalan payment_review dan pemeriksaan ulang.
- Penolakan perubahan nomor antrean serta status tidak dikenal.
- Penolakan pembatalan pending yang sudah kedaluwarsa.
- Tidak ada pengiriman email baru dalam pengujian.

### Pemisahan Antar Gerai

Perintah:

php artisan barbertime:verify-booking-isolation

Pemeriksaan menggunakan dua gerai aktif sementara:

- Setiap pengelola hanya mendapat daftar gerainya.
- Header dan konteks gerai lain tidak mengganti kepemilikan data.
- Detail booking gerai lain ditolak dengan HTTP 404.
- Perubahan booking gerai lain ditolak dengan HTTP 404.
- Parameter shop_id dan user_id ditolak.
- Perubahan yang sah tetap terbatas pada booking milik akun.
- Booking gerai lain tetap tidak berubah.

Seluruh pemeriksaan kedua command berstatus LULUS.
Transaksi dibatalkan sehingga data sementara tidak disimpan.

Command memanggil controller secara langsung.
Pengujian berjalan berurutan dan belum menguji permintaan
yang masuk tepat bersamaan.

## Pemeriksaan Regresi

Pemeriksaan sebelumnya dijalankan kembali setelah perubahan
kapasitas dan dashboard:

- barbertime:verify-slots
- barbertime:verify-bookings
- barbertime:verify-booking-payments
- barbertime:verify-dashboard

Pengujian pembayaran juga dijalankan kembali setelah
penyesuaian BookingVerificationController.

Seluruh pemeriksaan tersebut berhasil.

## Pemeriksaan Teknis

- Sintaks PHP diperiksa.
- Route daftar, detail, dan PATCH status terdaftar.
- Template email berhasil dikompilasi.
- Build frontend berhasil.
- Kesalahan penempatan kode React pada routes/web.php
  diperbaiki dengan mengembalikan isi route PHP.

## Bukti Dokumentasi

- Daftar dan detail booking pengelola.
- Tombol tindakan pelayanan.
- Status pelanggan dan riwayat booking.
- Dashboard sebelum dan setelah perubahan status.
- Hasil penolakan perubahan melalui Console.
- Penolakan akses pada tiga kondisi akun.
- Hasil kedua command pengujian.
- Tampilan layar kecil.

## Status dan Batas Pekerjaan

BT-013 telah diimplementasikan dan menjalani pengujian
yang dicatat di atas.

Peninjauan mencakup informasi booking, nominal lokal,
catatan pembayaran, serta pembatalan sesuai kondisi.
Konfirmasi pembayaran manual yang melewati verifikasi
Midtrans tidak disediakan.

Pengembalian dana dan penjadwalan ulang tidak berjalan otomatis.

Pagination daftar tersedia pada backend. Perpindahan
antarhalaman di browser dengan lebih dari sepuluh booking
belum dicatat sebagai pengujian manual.