# Progres 33 — BT-007 Email Konfirmasi Booking melalui Mailtrap

Tanggal: 19 Desember 2026

## Tujuan

Mengirim email konfirmasi kepada pelanggan setelah pembayaran
penuh berhasil diverifikasi, booking dikonfirmasi, dan nomor
antrean diterbitkan.

## Implementasi

- Menambahkan BookingConfirmationMail sebagai penyusun email.
- Menambahkan template emails.booking-confirmation.
- Menambahkan BookingConfirmationService untuk pengiriman
  dan pencatatan status email.
- Memperbarui BookingVerificationController agar pengiriman
  diproses setelah transaksi pembayaran berhasil commit.
- Menggunakan konfigurasi SMTP Mailtrap Email Sandbox.
- Menggunakan rincian layanan dari snapshot booking.
- Menampilkan jadwal kunjungan dalam WIB.
- Menambahkan tautan menuju informasi booking pada gerai terkait.

## Isi Email

- Nama pelanggan.
- Nama dan alamat gerai.
- Kode booking.
- Nomor antrean.
- Jadwal mulai dan selesai pelayanan.
- Rincian layanan, durasi, jumlah, dan subtotal.
- Total pembayaran.
- Tautan informasi booking.

## Ketentuan Pengiriman

Email hanya diproses jika:

- Status booking confirmed.
- Status pembayaran paid.
- Nomor antrean sudah tersedia.
- email_sent_at masih kosong.

Pengiriman dilakukan setelah transaksi pembayaran tersimpan.
Layanan memeriksa kembali kelayakan booking dengan lock baris.

Jika pengiriman berhasil:
- email_status menjadi sent.
- email_sent_at terisi.

Jika pengiriman gagal:
- email_status menjadi failed.
- Pembayaran dan booking yang sudah dikonfirmasi tetap tersimpan.
- Pemeriksaan pembayaran berikutnya dapat mencoba pengiriman ulang.

Booking yang telah memiliki email_sent_at tidak dikirim ulang
dalam proses normal.

## Pengujian Berhasil

### Pengiriman ke Mailtrap

- Email konfirmasi berhasil masuk ke inbox Mailtrap.
- Informasi pelanggan, gerai, kode booking, nomor antrean,
  jadwal, layanan, dan total pembayaran sesuai.
- email_status tercatat sent.
- email_sent_at terisi.
- Tautan email membuka informasi booking yang benar.

### Pencegahan Email Ganda

- Pemeriksaan pembayaran dilakukan kembali sebanyak dua kali.
- Tidak muncul email tambahan untuk kode booking yang sama.
- email_sent_at tetap sama.
- Nomor antrean tetap sama.

### Kegagalan SMTP

- Menggunakan booking baru yang telah dibayar.
- Konfigurasi SMTP sementara diarahkan ke koneksi lokal
  yang tidak tersedia.
- Verifikasi pembayaran tetap mengonfirmasi booking.
- Status pembayaran tetap paid.
- Nomor antrean dan paid_at tetap diterbitkan.
- email_status tercatat failed.
- email_sent_at tetap NULL.

### Percobaan Ulang

- Konfigurasi SMTP Mailtrap dikembalikan.
- Cache konfigurasi dibersihkan.
- Pemeriksaan pembayaran dilakukan kembali.
- Email konfirmasi berhasil masuk ke Mailtrap.
- email_status berubah menjadi sent.
- email_sent_at terisi.
- Nomor antrean dan paid_at tidak berubah.

Seluruh pengujian di atas memberikan hasil sesuai harapan.

## Bukti Dokumentasi

- Email konfirmasi di Mailtrap.
- Informasi booking pada website.
- Hasil SQL status pengiriman berhasil.
- Hasil SQL pengiriman gagal.
- Hasil SQL pengiriman ulang.
- Pemeriksaan tidak adanya email ganda.

## Status dan Batas Pekerjaan

BT-007 telah diimplementasikan dan menjalani pengujian
yang dicatat di atas.

Pengiriman berjalan langsung setelah commit dan belum
menggunakan antrean pekerjaan atau queue worker.

Status sent menunjukkan pengiriman telah diserahkan
ke mailer; penerimaan diuji melalui inbox Mailtrap.

Penanda email_sent_at mencegah pengiriman ulang dalam
proses normal. Mekanisme ini belum menjamin pengiriman
tepat satu kali jika proses berhenti setelah SMTP menerima
email tetapi sebelum penanda pengiriman tersimpan.

Kredensial SMTP disimpan pada konfigurasi lokal .env
dan tidak disertakan dalam commit.