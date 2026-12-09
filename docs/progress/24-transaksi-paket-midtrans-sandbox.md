# 24. Pembuatan Transaksi Paket melalui Midtrans Sandbox

Tanggal: 2026-12-09

## Fitur terkait
BT-016 – Aktivasi dan Perpanjangan Paket Gerai.

## Tujuan
Menghubungkan invoice paket gerai dengan transaksi
pembayaran Midtrans Sandbox.

## Implementasi
- Menambahkan konfigurasi endpoint Midtrans Sandbox.
- Menyimpan kredensial pembayaran melalui environment.
- Membuat MidtransService menggunakan HTTP client Laravel.
- Menambahkan endpoint penyiapan invoice pembayaran.
- Menggunakan invoice pending yang masih berlaku,
  atau membuat invoice baru jika tidak tersedia.
- Menambahkan endpoint pembuatan transaksi pembayaran.
- Membatasi invoice berdasarkan gerai milik akun pemilik.
- Mengambil nominal pembayaran dari invoice di database.
- Menyimpan Snap token pada invoice.
- Menggunakan kembali token tersimpan untuk permintaan
  pembayaran ulang selama invoice masih berlaku.
- Menolak pembayaran invoice yang bukan pending
  atau telah melewati batas pembayaran.
- Mengembalikan URL pembayaran Sandbox.

## Endpoint
- POST /api/subscriptions/invoices
- POST /api/subscriptions/invoices/{invoiceId}/payment

## Hasil pengujian yang dikonfirmasi
- Backend berhasil membuat transaksi Midtrans Sandbox.
- URL pembayaran berhasil dibuka.
- Nominal pembayaran tampil Rp99.000.
- Deskripsi pembayaran sesuai paket gerai.
- Kode pesanan sesuai invoice yang disiapkan.

## Kendala dan penyelesaian
Permintaan awal ditolak Midtrans dengan HTTP 401.
Konfigurasi diperbaiki menggunakan Server Key Sandbox
yang dibuat melalui dashboard Midtrans.
Setelah konfigurasi dimuat ulang, transaksi berhasil dibuat.

## File terkait
- config/barbertime.php
- app/Services/MidtransService.php
- app/Http/Controllers/SubscriptionController.php
- routes/web.php

## Batas penyelesaian
Tahap ini menyelesaikan koneksi dan pembuatan transaksi
pembayaran Sandbox melalui pengujian backend.

Pengujian menggunakan Console browser.
Tombol pembayaran permanen belum ditambahkan
pada halaman langganan.

Pembayaran belum digunakan untuk mengaktifkan paket.
Verifikasi pembayaran, aktivasi, dan perpanjangan
dilanjutkan pada tahap berikutnya.
BT-016 belum selesai secara keseluruhan.

## Kredensial
Nilai kredensial disimpan pada .env dan tidak
dimasukkan ke GitHub maupun catatan progres.