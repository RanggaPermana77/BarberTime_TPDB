# 40. Pembaruan Dependensi dan Pengujian Regresi

Tanggal: 24 Desember 2026

## Pemeriksaan Awal

- Working tree bersih sebelum pembaruan.
- Seluruh migration berstatus Ran.
- Sepuluh perintah pengujian otomatis berhasil dijalankan sebelum pembaruan.
- Build frontend berhasil.

## Pembaruan Dependensi

- Memperbarui dependensi npm melalui npm audit fix tanpa --force.
- Memperbarui Laravel Framework dari 12.70.0 menjadi 12.78.0.
- Memperbarui paket Symfony, phpdotenv, dan dependensi terkait.
- Memperbarui Laravel Pint dari 1.30.4 menjadi 1.30.7.
- Perubahan versi paket dicatat pada composer.lock dan package-lock.json.

## Hasil Verifikasi Setelah Pembaruan

- Composer audit tidak melaporkan advisori kerentanan.
- Audit npm telah dinyatakan bersih pada pemeriksaan sebelumnya.
- Composer check-platform-reqs berhasil pada lingkungan lokal.
- Build frontend berhasil.
- Sepuluh perintah pengujian otomatis kembali LULUS:
  1. verify-database
  2. verify-slots
  3. verify-bookings
  4. verify-booking-payments
  5. verify-booking-history
  6. verify-booking-management
  7. verify-booking-isolation
  8. verify-dashboard
  9. verify-transaction-reports
  10. verify-shop-profile

Data sementara pengujian dibatalkan menggunakan rollback.

## Pengujian Integrasi Melalui Browser

Sebelum pembaruan dependensi, alur berikut telah diperiksa:
- Pendaftaran pengelola dan gerai Barber Integrasi 01.
- Aktivasi paket melalui pembayaran Midtrans Sandbox.
- Pemeriksaan ulang pembayaran tanpa penambahan masa aktif.
- Pengaturan layanan dan jadwal operasional.
- Pembuatan booking dan penahanan kapasitas slot.
- Verifikasi pembayaran dan penerbitan nomor antrean.
- Pengiriman email konfirmasi melalui Mailtrap.
- Riwayat pelanggan, dashboard pengelola, detail booking, dan laporan transaksi.

## Pekerjaan Berikutnya

- Mengonfirmasi kembali alur browser setelah pembaruan dependensi.
- Menyelesaikan pengujian Mulai pelayanan hingga Selesai untuk booking
  tanggal 24 Desember 2026 pukul 09.00 WIB setelah waktunya tiba.
- Melanjutkan pemeriksaan konfigurasi dan lingkungan hosting.

Kelulusan audit dan pengujian otomatis belum menandakan seluruh
pengujian integrasi serta persiapan hosting telah selesai.