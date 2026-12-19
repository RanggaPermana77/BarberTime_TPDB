# Progres 32 — BT-006 Pembayaran Penuh dan Penerbitan Nomor Antrean

Tanggal: 19 Desember 2026

## Tujuan

Mengimplementasikan pembayaran penuh booking melalui Midtrans
Sandbox dan menerbitkan nomor antrean setelah pembayaran
berhasil diverifikasi oleh backend.

## Implementasi

### Pembuatan Transaksi Pembayaran

- Menambahkan BookingPaymentController.
- Pembayaran hanya dapat diakses pelanggan pemilik booking
  pada gerai yang sesuai.
- Memeriksa status booking, batas pembayaran, waktu kunjungan,
  dan keaktifan paket gerai.
- Menggunakan harga serta rincian layanan dari snapshot booking.
- Memastikan jumlah subtotal sesuai dengan total tagihan.
- Membuat transaksi Midtrans Snap dengan batas pembayaran
  yang mengikuti expires_at booking.
- Menyimpan token Snap dan event snap_created.
- Menggunakan kembali transaksi Snap yang sudah tersedia
  tanpa memperpanjang batas pembayaran.

### Verifikasi Pembayaran

- Menambahkan BookingVerificationController.
- Mengambil status pembayaran melalui API Midtrans di backend.
- Memeriksa kesesuaian order_id, nominal, mata uang,
  dan informasi keberhasilan pembayaran.
- Mengonfirmasi booking setelah pembayaran penuh tervalidasi
  dan kapasitas masih tersedia.
- Menerbitkan nomor antrean berurutan per gerai
  dan tanggal kunjungan.
- Mempertahankan nomor antrean serta waktu validasi
  ketika pembayaran diperiksa ulang.
- Mencatat event pembayaran tanpa menggandakan event
  untuk status yang sama.

### Pemeriksaan Kapasitas

- Menambahkan remainingForBooking pada SlotAvailabilityService.
- Memeriksa kapasitas berdasarkan interval waktu booking.
- Mengecualikan booking yang sedang diperiksa dari perhitungan.
- Menggunakan jadwal operasional dan kapasitas gerai terkini.
- Mengecualikan status payment_review dari penggunaan kapasitas.

### Peninjauan Pembayaran

- Pembayaran berhasil yang tidak dapat dikonfirmasi karena
  perubahan status, jadwal, atau kapasitas masuk payment_review.
- Pembayaran terlambat saat kapasitas sudah terisi tidak
  menerbitkan nomor antrean.
- Perubahan status pembayaran yang sebelumnya lunas
  diarahkan ke peninjauan pengelola.
- Respons pending tidak menurunkan status pembayaran
  yang sudah tercatat lunas.

### Antarmuka Pelanggan

- Menambahkan tombol Bayar sekarang.
- Menambahkan tombol Periksa pembayaran.
- Mempertahankan tombol Perbarui status untuk membaca
  data booking lokal.
- Menampilkan status pembayaran, waktu validasi,
  dan nomor antrean.
- Menampilkan pemberitahuan ketika booking memerlukan peninjauan.
- Menyembunyikan tombol pembayaran setelah batas waktu berakhir
  atau booking tidak lagi menunggu pembayaran.
- Memperbaiki karakter teks yang sebelumnya tidak terbaca.

## Endpoint

| Method | Endpoint | Fungsi |
| --- | --- | --- |
| POST | /api/bookings/{bookingId}/payment | Menyiapkan atau menggunakan kembali transaksi pembayaran |
| POST | /api/bookings/{bookingId}/check-payment | Memverifikasi pembayaran dan menerbitkan nomor antrean |

Kedua endpoint berada di dalam middleware shop dan auth.
Pemeriksaan kepemilikan, peran pelanggan, serta gerai
diterapkan pada controller.

## Pengujian Midtrans Sandbox

### Pembayaran Berhasil

- Membuat booking pelanggan.
- Membuka pembayaran Midtrans Snap.
- Memilih BCA Virtual Account.
- Menyelesaikan pembayaran melalui simulator Sandbox.
- Memeriksa pembayaran melalui halaman booking.
- Status booking menjadi Terkonfirmasi.
- Status pembayaran menjadi Lunas.
- Nomor antrean berhasil diterbitkan.
- Pemeriksaan ulang dan pemuatan ulang halaman tidak
  mengubah nomor antrean.

### Pembayaran Pending

- Membuka transaksi tanpa menyelesaikan pembayaran.
- Pemeriksaan pembayaran tidak menerbitkan nomor antrean.
- Booking tetap menunggu pembayaran.
- Batas pembayaran tidak bertambah.

### Kedaluwarsa

- Menunggu batas pembayaran berakhir.
- Tombol Bayar sekarang tidak lagi ditampilkan.
- Nomor antrean tidak diterbitkan.
- Status kedaluwarsa ditampilkan sesuai hasil pemeriksaan.
- Kapasitas tersedia kembali selama belum diisi booking lain
  dan waktu kunjungan belum lewat.

## Pengujian Pembatasan Akses

| Kondisi | Hasil |
| --- | --- |
| Pelanggan lain membaca booking | HTTP 404 |
| Pelanggan lain membuka pembayaran | HTTP 404 |
| Pelanggan lain memverifikasi pembayaran | HTTP 404 |
| Tanpa login membaca booking | HTTP 401 |
| Tanpa login membuka pembayaran | HTTP 401 |
| Tanpa login memverifikasi pembayaran | HTTP 401 |
| Pengelola membaca booking melalui endpoint pelanggan | HTTP 403 |
| Pengelola membuka pembayaran pelanggan | HTTP 403 |
| Pengelola memverifikasi pembayaran pelanggan | HTTP 403 |
| Pelanggan pemilik membaca booking pada gerai asal | HTTP 200 |
| Membaca booking melalui konteks gerai lain | HTTP 404 |
| Membuka pembayaran melalui konteks gerai lain | HTTP 404 |
| Memverifikasi pembayaran melalui konteks gerai lain | HTTP 404 |

Seluruh pengujian di atas memberikan hasil sesuai harapan.

## Pengujian Otomatis

Menambahkan perintah:

php artisan barbertime:verify-booking-payments

Perintah menggunakan respons Midtrans tiruan tanpa mengirim
permintaan ke layanan Midtrans.

Pemeriksaan mencakup:

1. Keaktifan gerai sementara.
2. Pembuatan transaksi pembayaran.
3. Nominal dan rincian berdasarkan snapshot booking.
4. Batas Snap mengikuti batas pembayaran booking.
5. Penggunaan ulang transaksi tanpa menggandakan event.
6. Pembayaran pending tidak menerbitkan antrean.
7. Penolakan nominal yang tidak sesuai.
8. Penolakan kode transaksi yang tidak sesuai.
9. Penolakan mata uang yang tidak sesuai.
10. Penolakan informasi keberhasilan yang belum lengkap.
11. Respons tidak sesuai tidak mengubah booking menjadi lunas.
12. Percobaan ditolak tidak menerbitkan antrean.
13. Pembayaran lunas menerbitkan antrean pertama.
14. Verifikasi berulang tidak menggandakan antrean atau event.
15. Booking berikutnya mendapat nomor antrean berbeda.
16. Respons pending tidak menurunkan status lunas.
17. Booking pengganti mengisi kapasitas yang dilepas.
18. Pembayaran terlambat saat penuh masuk peninjauan.
19. Booking pengganti tidak berubah.
20. Pemeriksaan ulang peninjauan tidak menerbitkan antrean.
21. Pembayaran terlambat dengan status lokal masih pending
    dapat dikonfirmasi jika kapasitas masih tersedia.
22. Booking melewati batas waktu tidak dapat membuka pembayaran.
23. Penolakan booking kedaluwarsa tidak membuat transaksi Snap.
24. Status expire tidak menerbitkan antrean.
25. Status cancel tidak menerbitkan antrean.
26. Perubahan pembayaran lunas masuk peninjauan.
27. Booking lunas lain tetap tidak berubah.

Seluruh pemeriksaan berstatus LULUS.
Transaksi pengujian dibatalkan sehingga data sementara
tidak disimpan.

Pengujian memanggil controller secara langsung dan berjalan
berurutan. Pengujian ini tidak membuktikan perilaku permintaan
yang masuk tepat bersamaan.

## Pengujian Antarmuka

- Tampilan desktop berhasil digunakan.
- Tampilan berukuran 390 × 844 telah diperiksa.
- Kode booking, rincian layanan, dan total tagihan terbaca.
- Status pembayaran dan nomor antrean terlihat jelas.
- Tombol pemeriksaan pembayaran dan pembaruan status berfungsi.
- Tombol pembayaran tidak muncul pada booking lunas.
- Hitung mundur dan tombol pada booking pending tampil sesuai.

## Bukti Dokumentasi

- Halaman pembayaran Midtrans Sandbox.
- Hasil pembayaran berhasil dan nomor antrean.
- Hasil pemeriksaan pembayaran pending.
- Status kedaluwarsa dan ketersediaan kapasitas.
- Hasil pengujian pembatasan akses melalui Console.
- Hasil pengujian otomatis melalui Terminal.
- Tampilan halaman booking pada ukuran layar kecil.

## Status dan Batas Pekerjaan

Alur BT-006 telah diimplementasikan dan menjalani pengujian
yang dicatat di atas.

Pembayaran menggunakan Midtrans Sandbox.
Verifikasi dilakukan melalui tombol Periksa pembayaran
yang meminta backend mengambil status dari Midtrans.

Webhook belum digunakan.
Peninjauan dan pengembalian dana untuk payment_review
belum memiliki alur pengelolaan otomatis.