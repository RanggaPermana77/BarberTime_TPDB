# 23. Halaman Langganan Pemilik Gerai

Tanggal: 2026-12-09

## Fitur terkait
BT-016 – Aktivasi dan Perpanjangan Paket Gerai.

## Tujuan
Menyediakan halaman untuk melihat status paket,
masa berlaku, identitas gerai, dan riwayat invoice
milik pemilik yang sedang login.

## Implementasi
- Menambahkan halaman /langganan.
- Mengambil data melalui GET /api/subscriptions/current.
- Menampilkan identitas dan tautan halaman gerai.
- Menampilkan harga, status, dan masa berlaku paket.
- Menampilkan riwayat invoice beserta status,
  batas pembayaran, waktu pembayaran, dan periode paket.
- Menampilkan keterangan apabila batas pembayaran
  invoice pending sudah terlewati.
- Menyediakan tombol muat ulang data.
- Menampilkan ajakan masuk untuk pengguna tanpa login.
- Menampilkan penolakan akses untuk akun pelanggan.
- Menambahkan tampilan responsif dan tabel yang
  dapat digeser pada layar kecil.

## Perbaikan autentikasi API
- Mengatur redirect tamu ke /masuk.
- Mengatur respons exception pada api/* menjadi JSON.
- Memperbaiki error Route [login] not defined
  saat endpoint dibuka tanpa login.

## Hasil pengujian
Pengujian manual dikonfirmasi sesuai oleh pengguna:
- Pemilik dapat melihat identitas gerai dan invoice sendiri.
- Harga dan status paket sesuai respons API.
- Refresh dan muat ulang berhasil menampilkan data.
- Pengguna tanpa login mendapatkan ajakan masuk
  pada halaman /langganan.
- Endpoint terlindungi memberikan respons 401
  ketika diakses tanpa login.
- Akun pelanggan mendapatkan penolakan akses.
- Endpoint memberikan respons 403 untuk akun pelanggan
  tanpa mengirimkan data invoice.
- Tampilan layar kecil mengikuti lebar layar.
- Tabel invoice dapat digeser di dalam kotaknya.

## File terkait
- resources/js/pages/Subscription.jsx
- resources/css/subscription-current.css
- resources/js/main.jsx
- bootstrap/app.php

## Batas penyelesaian
Halaman ini menampilkan informasi langganan.
Muat ulang dan penampilan batas waktu tidak mengubah
status invoice maupun masa berlaku paket.

Pembayaran, aktivasi, dan perpanjangan paket
belum diimplementasikan pada tahap ini.
BT-016 belum selesai secara keseluruhan.