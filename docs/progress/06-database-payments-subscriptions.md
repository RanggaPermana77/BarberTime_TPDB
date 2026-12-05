# Database — Payment Events dan Subscription Invoices

Tanggal: 06-12-2026

## Perubahan
- Membuat payment_events untuk peristiwa pembayaran booking.
- Menambahkan unique gabungan booking_id dan status.
- Membuat subscription_invoices untuk tagihan langganan gerai.
- Menambahkan kode invoice unik dan snapshot nominal/periode.
- Mengikuti tipe, nullable, dan default rancangan UTS.

## Aturan aplikasi berikutnya
- Event pembayaran referensi saat ini hanya mencatat paid.
- Invoice langganan menggunakan kode SUB-.
- Harga paket ditentukan backend sebesar Rp99.000.
- Invoice berlaku 30 menit.
- Aktivasi harus idempotent dan memperbarui subscription_until.
- Pembayaran langganan terpisah dari pembayaran booking.

## Pengujian
Isi hasil aktual migration dan pemeriksaan struktur.

## Progres
Schema delapan tabel inti telah tersedia.
Model, relasi Eloquent, seeder, dan isolasi gerai belum selesai.