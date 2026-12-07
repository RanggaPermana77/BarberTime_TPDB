# API Publik Beranda

Tanggal: 2026-12-07

## Perubahan
- Membuat BookingController dengan metode meta dan services.
- Menambahkan GET /api/meta dan GET /api/services.
- Mendaftarkan alias middleware shop ke ResolveShop.
- Membaca layanan aktif dan jadwal berdasarkan konteks gerai.

## Pengujian
- GET /api/services berhasil mengembalikan empat layanan contoh.
- GET /api/meta berhasil mengembalikan identitas gerai dan tujuh jadwal.
- shop_active bernilai false karena langganan belum aktif.

## Status
API publik tersedia.
Pengambilan data melalui React dikerjakan pada langkah berikutnya.
Belum termasuk implementasi enam fitur sprint khusus.