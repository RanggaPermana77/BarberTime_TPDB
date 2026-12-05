# Database — Shops dan Users

Tanggal: 06-12-2026

## Tujuan
Membuat identitas gerai dan melengkapi akun pengguna sesuai UTS.

## Perubahan
- Membuat tabel shops.
- Menambahkan shop_id nullable dengan foreign key pada users.
- Menambahkan phone nullable dan role default customer.
- Tidak menambahkan unique pada users.shop_id.

## Pemetaan referensi
- Struktur mengikuti tabel shops dan users pada dokumen UTS.
- Kolom tambahan users mengikuti hasil akhir migration ZIP.
- Kolom dasar users tetap menggunakan migration bawaan Laravel.
- Belum membuat data contoh atau mengaktifkan langganan.

## Pengujian
Isi hasil aktual migrate, migrate:status, dan pemeriksaan struktur.

## Progres
Dua dari delapan tabel inti telah tersedia.