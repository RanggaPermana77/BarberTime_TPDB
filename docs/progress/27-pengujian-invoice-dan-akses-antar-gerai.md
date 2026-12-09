# 27. Pengujian Invoice dan Akses Antar-Gerai

Tanggal: 2026-12-09

## Fitur terkait
BT-016 – Aktivasi dan Perpanjangan Paket Gerai.

## Tujuan
Memastikan invoice kedaluwarsa tidak menambahkan masa aktif
dan akun pemilik tidak dapat mengakses invoice gerai lain.

## Hasil pengujian
- Pemeriksaan invoice lunas tetap berjalan setelah
  pengembalian perubahan webhook.
- Invoice yang dikonfirmasi kedaluwarsa oleh Midtrans
  ditampilkan dengan status Kedaluwarsa.
- Invoice kedaluwarsa tidak memiliki waktu verifikasi lunas
  maupun periode paket.
- Pemeriksaan invoice kedaluwarsa tidak menambah masa aktif.
- Pengujian akses dilakukan menggunakan pemilik gerai kedua
  terhadap invoice milik gerai pertama.
- Endpoint payment menolak akses dengan HTTP 404.
- Endpoint check-payment menolak akses dengan HTTP 404.

## Perbaikan
Endpoint payment sebelumnya menghasilkan HTTP 502
ketika invoice gerai lain tidak ditemukan.

Penyebabnya adalah penangkapan RuntimeException
yang mencakup pencarian dan validasi invoice.

Penanganan tersebut dipersempit ke pemanggilan
layanan Midtrans, sehingga:
- Invoice yang tidak ditemukan menghasilkan HTTP 404.
- Penolakan kondisi invoice mempertahankan status HTTP-nya.
- Kegagalan layanan Midtrans ditangani sebagai HTTP 502.

## File yang diubah
- app/Http/Controllers/SubscriptionController.php

## Alur verifikasi lokal
Pembayaran menggunakan Midtrans Sandbox.
Pemilik menekan Periksa pembayaran untuk meminta
backend memverifikasi status langsung ke Midtrans.

Ngrok tidak digunakan.
Perubahan percobaan webhook telah dikembalikan.
Penerimaan webhook otomatis tidak dinyatakan selesai.

Mailtrap digunakan untuk kebutuhan pengujian email
pada tahap implementasi email berikutnya.

## Batas pengujian
Pengujian ini mencakup invoice kedaluwarsa dan
penolakan akses invoice antar-gerai.

Simulasi pembayaran berstatus deny, cancel, atau failure
belum dinyatakan lulus pada tahap ini.