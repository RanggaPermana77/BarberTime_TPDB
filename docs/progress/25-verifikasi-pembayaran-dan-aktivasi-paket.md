# 25. Verifikasi Pembayaran dan Aktivasi Paket Gerai

Tanggal: 2026-12-09

## Fitur terkait
BT-016 – Aktivasi dan Perpanjangan Paket Gerai.

## Tujuan
Memverifikasi pembayaran melalui server Midtrans
dan menambahkan masa aktif paket setelah pembayaran
berhasil tervalidasi.

## Implementasi
- Menambahkan SubscriptionVerificationController.
- Menambahkan endpoint pemeriksaan pembayaran invoice.
- Membatasi akses untuk akun pemilik gerai.
- Membatasi invoice berdasarkan shop_id pemilik.
- Mengambil status transaksi langsung dari Midtrans.
- Memeriksa kesesuaian kode invoice dan nominal pembayaran.
- Memeriksa mata uang IDR apabila disertakan dalam respons.
- Menerima settlement atau capture dengan fraud_status accept
  sebagai pembayaran berhasil.
- Tidak menambahkan masa aktif untuk pembayaran
  yang belum berhasil.
- Memperbarui status invoice menjadi paid setelah valid.
- Mencatat waktu verifikasi pertama pada paid_at.
- Mengisi period_start dan period_end pada invoice.
- Memperbarui subscription_until pada gerai.
- Menggunakan transaksi database dan penguncian baris
  untuk mencegah penerapan invoice yang sama berulang kali.

## Perhitungan masa aktif
- Paket tidak aktif: periode dimulai saat verifikasi berhasil.
- Paket masih aktif: periode dimulai dari akhir masa aktif.
- Durasi menggunakan satu bulan kalender tanpa overflow.
- Invoice yang sudah paid tidak menambah masa aktif lagi
  ketika diperiksa ulang.

## Endpoint
POST /api/subscriptions/invoices/{invoiceId}/check-payment

## Hasil pengujian
Pengujian manual berikut dikonfirmasi sesuai oleh pengguna:
- Sebelum pembayaran, invoice tetap pending.
- Sebelum pembayaran, gerai uji belum aktif.
- Pembayaran berhasil disimulasikan melalui Midtrans Sandbox.
- Pemeriksaan backend menghasilkan invoice paid.
- Pemeriksaan pertama menghasilkan applied true.
- Gerai menjadi aktif dengan periode satu bulan.
- subscription_until sesuai period_end invoice.
- Pemeriksaan ulang menghasilkan applied false.
- Periode invoice dan masa aktif gerai tidak bertambah lagi.
- Setelah refresh, halaman langganan menampilkan
  paket aktif dan invoice lunas.

## Kendala pengujian
Pengujian sempat gagal dengan ERR_CONNECTION_REFUSED
karena server Laravel tidak dapat dijangkau pada port 8000.
Pengujian dilanjutkan setelah server dijalankan kembali.

## File terkait
- app/Http/Controllers/SubscriptionVerificationController.php
- routes/web.php

## Batas penyelesaian
Verifikasi dan aktivasi telah diuji melalui Console browser.
Tombol pembayaran dan pemeriksaan permanen pada halaman
langganan belum ditambahkan.

Webhook otomatis dan pengujian perpanjangan paket
belum diselesaikan pada tahap ini.
BT-016 belum dinyatakan selesai seluruhnya.