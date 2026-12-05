# Konteks Gerai

Tanggal: 06-12-2026

## Perubahan
- Membuat ShopContext dengan binding scoped.
- Membuat trait BelongsToShop.
- Memasang scope pada Service, OperationalSchedule, dan Booking.
- Membuat ResolveShop dan mendaftarkan alias middleware shop.
- Menyiapkan resolusi gerai melalui header, akun, atau gerai bawaan.
- Membersihkan konteks setelah request.

## Koreksi terhadap referensi
- Query tanpa konteks menghasilkan nol baris.
- Pembuatan data tanpa konteks atau dengan shop_id berbeda ditolak.
- Gerai bawaan dicari berdasarkan slug barbertime, bukan asumsi ID 1.

## Pengujian
Isi hasil aktual pemeriksaan syntax dan query Tinker.
Pengujian isolasi dengan data dan request HTTP belum dilakukan.

## Status
Middleware belum dipasang pada route bisnis karena API belum dibuat.
Seeder gerai bawaan dikerjakan pada langkah berikutnya.