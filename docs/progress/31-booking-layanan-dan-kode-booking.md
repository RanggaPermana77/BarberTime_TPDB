# Progres 31 — BT-005 Booking Layanan dan Kode Booking

Tanggal: 19 Desember 2026
Sprint: 3 — Implementasi Booking, Pembayaran, dan Antrean

## Tujuan

Mengimplementasikan booking layanan oleh pelanggan,
penerbitan kode booking, penyimpanan snapshot layanan,
dan penahanan kapasitas selama 15 menit.

## Implementasi Backend

Menambahkan BookingCreationController untuk:

- Memastikan pengguna merupakan pelanggan.
- Memeriksa status langganan gerai.
- Memvalidasi layanan, tanggal, dan jam kunjungan.
- Mengunci gerai dan layanan dalam transaksi database.
- Memeriksa ulang ketersediaan slot sebelum penyimpanan.
- Menyimpan booking dan rincian layanan secara bersamaan.
- Menghasilkan kode booking.
- Menetapkan batas pembayaran 15 menit sejak pembuatan.

Status awal booking adalah pending, pembayaran unpaid,
dan queue_number bernilai NULL.

Harga, durasi, identitas pelanggan, gerai, status transaksi,
dan nomor antrean ditentukan oleh backend.

Snapshot layanan mencakup nama, harga, durasi,
jumlah, dan subtotal.

Permintaan ulang untuk pelanggan, layanan, dan jam yang
sama menggunakan booking pending yang masih berlaku.
Pengulangan tidak membuat booking tambahan dan tidak
memperpanjang batas pembayaran.

Menambahkan BookingReadController untuk mengambil
booking berdasarkan gerai dan pelanggan yang login.

## Endpoint API

| Metode | Endpoint | Fungsi |
|---|---|---|
| POST | /api/bookings | Membuat atau menggunakan kembali booking pending |
| GET | /api/bookings/{bookingId} | Membaca booking milik pelanggan |

Kedua endpoint menggunakan middleware autentikasi.
Pembacaan booking dibatasi berdasarkan user_id dan shop_id.

## Implementasi Frontend

Menambahkan halaman:

- /booking
- /booking/{bookingId}

Halaman juga mendukung alamat gerai, misalnya:

    /b/barber-uji-01/booking

Formulir menyediakan pilihan layanan, tanggal,
pemeriksaan jam, pemilihan slot, dan pembuatan booking.

Halaman hasil menampilkan:

- Kode booking.
- Waktu kunjungan dan selesai pelayanan dalam WIB.
- Status booking dan pembayaran.
- Batas pembayaran dan hitung mundur.
- Nomor antrean yang belum diterbitkan.
- Snapshot rincian layanan dan total tagihan.
- Tombol pembaruan status.

Hitung mundur menggunakan acuan waktu server.
Pemuatan ulang tidak mengubah kode atau memperpanjang
batas pembayaran.

## Penahanan Kapasitas

Booking pending yang belum kedaluwarsa memakai kapasitas
pada interval pelayanan yang dipilih.

Setelah expires_at terlewati, booking pending tidak lagi
dihitung dalam kapasitas oleh SlotAvailabilityService.

Booking lunas tetap dihitung sesuai interval kunjungannya,
sedangkan booking cancelled tidak memakai kapasitas.

Indikator kedaluwarsa pada endpoint pembacaan dan tampilan
dihitung dari status pembayaran serta expires_at.
Pembacaan tersebut tidak mengubah status database.

## Pengujian Pembuatan Booking

Delapan pemeriksaan melalui Console menghasilkan
sesuai: true:

1. Pengguna merupakan pelanggan.
2. Booking baru berhasil dibuat dengan HTTP 201.
3. Status awal pending, unpaid, dan antrean kosong.
4. Snapshot layanan tersimpan.
5. Waktu selesai mengikuti durasi layanan.
6. Batas pembayaran sekitar 15 menit sejak pembuatan.
7. Permintaan ulang memakai booking yang sama.
8. Booking pending menahan kapasitas slot.

Pemeriksaan SQL menunjukkan booking tersimpan pada
bookings dan rincian terhubung melalui booking_id
pada detail_bookings.

## Pengujian Penolakan

| Kondisi | Hasil |
|---|---|
| Total tagihan dikirim melalui formulir | HTTP 422 |
| shop_id dikirim melalui formulir | HTTP 422 |
| user_id dikirim melalui formulir | HTTP 422 |
| Tanggal sudah lewat | HTTP 422 |
| Tanggal lebih dari 30 hari ke depan | HTTP 422 |
| Jam tidak termasuk pilihan slot | HTTP 409 |
| Layanan berasal dari gerai lain | HTTP 404 |

Seluruh tujuh pemeriksaan menghasilkan sesuai: true.

## Pengujian Controller dan Kapasitas

Menambahkan perintah:

    php artisan barbertime:verify-bookings

Tiga belas pemeriksaan berstatus LULUS, mencakup:

- Pembuatan booking dan penyimpanan snapshot.
- Penahanan kapasitas oleh booking pending.
- Penolakan pelanggan lain ketika kapasitas penuh.
- Tidak bertambahnya data setelah permintaan ditolak.
- Penggunaan kembali booking pending tanpa perpanjangan.
- Penolakan interval yang bertumpang tindih.
- Penerimaan booking pada interval berurutan.
- Pelepasan kapasitas setelah pending kedaluwarsa.
- Pemesanan kembali slot yang telah dilepas.
- Pemakaian kapasitas oleh booking lunas.
- Pelepasan kapasitas setelah pembatalan.
- Snapshot tetap sama setelah katalog berubah.

Data pengujian dibuat dalam transaksi yang dibatalkan
setelah pemeriksaan sehingga tidak tersimpan.

Status lunas pada pengujian hanya disimulasikan untuk
memeriksa kapasitas, bukan hasil integrasi pembayaran BT-006.

## Pengujian Antarmuka

Formulir berhasil membuat booking dan mengarahkan pelanggan
ke halaman hasil dengan kode booking.

Pengujian meliputi:

- Pemilihan layanan, tanggal, dan jam tersedia.
- Tampilan hasil booking dan hitung mundur.
- Pemuatan ulang dengan kode dan batas waktu yang sama.
- Tampilan pada ukuran layar 390 × 844.

## Pengujian Akses Hasil Booking

| Kondisi | Hasil |
|---|---|
| Pelanggan membaca booking miliknya | HTTP 200 |
| Booking dibaca melalui gerai berbeda | HTTP 404 |
| Tanpa login | HTTP 401 |
| Akun pelanggan lain | HTTP 404 |
| Akun pemilik atau pengelola gerai | HTTP 403 |

Seluruh pemeriksaan menghasilkan sesuai: true.

## File yang Ditambahkan

- app/Http/Controllers/BookingCreationController.php
- app/Http/Controllers/BookingReadController.php
- app/Console/Commands/VerifyBookingCreation.php
- resources/js/pages/BookingPage.jsx
- resources/css/booking.css

## File yang Diubah

- routes/web.php
- resources/js/main.jsx

## Verifikasi

- Pemeriksaan sintaks PHP.
- Pemeriksaan route API booking.
- Build frontend menggunakan npm.cmd run build.
- Pengujian API, database, controller, dan antarmuka.

## Bukti Dokumentasi

- Formulir pemilihan layanan dan slot.
- Halaman hasil dengan kode booking dan hitung mundur.
- Hasil booking pada layar kecil.
- Tabel pengujian API dan penolakan.
- Data bookings dan detail_bookings pada phpMyAdmin.
- Hasil 13 pemeriksaan pada terminal.
- Penolakan akses booking oleh pengguna yang tidak berhak.

## Status dan Pekerjaan Berikutnya

BT-005 telah diimplementasikan dan menjalani pengujian
yang dicatat di atas.

Pembayaran booking melalui Midtrans Sandbox, validasi
pelunasan, dan penerbitan nomor antrean dilanjutkan
pada BT-006.