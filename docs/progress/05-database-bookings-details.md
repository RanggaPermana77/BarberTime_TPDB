# Database — Bookings dan Detail Bookings

Tanggal: 06-12-2026

## Tujuan
Membuat struktur pemesanan dan snapshot rincian layanan.

## Perubahan
- Membuat bookings dengan relasi gerai, pengguna, dan layanan.
- Menggunakan payment_amount sebagai nominal pembayaran.
- Mempertahankan service_id dan service_name pada bookings.
- Menambahkan kode unik, index tanggal, serta unique antrean
  berdasarkan gerai dan tanggal.
- Membuat detail_bookings untuk snapshot layanan.
- Menambahkan cascade pada booking_id dan set null pada
  service_id di detail_bookings.

## Pemetaan referensi
- Mengikuti schema akhir UTS dan hasil akhir migration ZIP.
- Tidak membuat kolom deposit karena proyek dimulai dari kosong.
- shop_id wajib tanpa default gerai, sesuai keputusan sebelumnya.
- Tidak melakukan backfill karena belum ada transaksi lama.

## Aturan aplikasi yang belum diterapkan
- Booking dan detail dibuat dalam satu transaksi.
- Satu detail layanan dibuat untuk setiap booking.
- Harga, durasi, subtotal, dan pembayaran penuh dihitung backend.
- Kesesuaian gerai, kapasitas, serta kedaluwarsa diperiksa aplikasi.

## Pengujian
Isi hasil aktual migration dan pemeriksaan struktur.

## Progres
Enam dari delapan tabel inti telah tersedia.