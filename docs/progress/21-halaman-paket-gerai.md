# 21. Halaman Informasi Paket Gerai

Tanggal: 2026-12-09

## Fitur terkait
BT-016 – Aktivasi dan Perpanjangan Paket Gerai.

## Tujuan
Menyediakan halaman informasi paket sebagai awal alur
pendaftaran dan langganan pemilik gerai BarberTime.

## Implementasi
- Membuat halaman /paket menggunakan komponen Plans.jsx.
- Mengambil informasi harga melalui endpoint
  GET /api/subscriptions/plans.
- Menampilkan harga paket Rp99.000 per bulan.
- Menampilkan manfaat dan fasilitas paket gerai.
- Menampilkan ilustrasi jadwal dengan penanda data contoh.
- Menyediakan tombol menuju pendaftaran gerai
  atau halaman langganan sesuai peran pengguna.
- Menyediakan indikator pemuatan, pesan kegagalan,
  dan pilihan untuk mencoba kembali.
- Menambahkan CSS responsif untuk desktop dan layar kecil.
- Menghubungkan halaman paket melalui main.jsx.
- Menyembunyikan pemberitahuan gerai tidak aktif
  pada halaman paket dan alur langganan.

## File frontend
- resources/js/pages/Plans.jsx
- resources/css/subscription.css
- resources/js/main.jsx

## Hasil pengujian
Pengujian manual berikut telah dikonfirmasi sesuai
oleh pengguna:
- Halaman /paket berhasil ditampilkan.
- Harga paket tampil sesuai informasi API.
- Tautan Lihat paket menuju bagian harga.
- Refresh tetap menampilkan halaman /paket.
- Tampilan layar kecil tersusun tanpa terpotong.
- Pemberitahuan gerai tidak aktif muncul pada
  beranda dan halaman layanan ketika shop_active false.
- Pemberitahuan tersebut tidak muncul pada /paket.

## Perbaikan selama implementasi
Menambahkan import React pada Plans.jsx untuk
memperbaiki error React is not defined yang
menyebabkan halaman kosong.

## Batas penyelesaian
Halaman informasi paket gerai telah selesai diuji.
BT-016 belum selesai secara keseluruhan.

Formulir pendaftaran pemilik dan gerai, pembayaran,
aktivasi, serta perpanjangan paket dilanjutkan
pada tahap berikutnya.