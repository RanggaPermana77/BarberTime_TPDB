# Database — Services dan Operational Schedules

Tanggal: 06-12-2026

## Tujuan
Membuat katalog layanan dan jadwal operasional per gerai.

## Perubahan
- Membuat services dengan harga, durasi, kategori, dan penanda contoh.
- Menyediakan deleted_at untuk soft delete layanan.
- Membuat operational_schedules dengan jam VARCHAR(5).
- Menambahkan unique gabungan shop_id dan weekday.
- Kedua tabel memiliki foreign key ke shops.

## Pemetaan referensi
- Struktur mengikuti rancangan database UTS.
- Default kategori Potong rambut mengikuti migration ZIP.
- Berbeda dari migration ZIP, shop_id tidak memiliki default gerai
  karena database pembangunan ulang dimulai tanpa data lama.
- Seeder dan aplikasi harus menetapkan shop_id secara eksplisit.

## Aturan aplikasi yang belum diterapkan
- Weekday hanya 1–7.
- Durasi layanan kelipatan 30 menit.
- Validasi jam operasional dan kapasitas.
- Gerai hasil registrasi dimulai dengan jadwal tertutup.
- Pembatasan akses berdasarkan konteks gerai.

## Pengujian
Isi hasil aktual migration dan pemeriksaan struktur.

## Progres
Empat dari delapan tabel inti telah tersedia.