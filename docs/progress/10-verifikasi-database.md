# Verifikasi Database

Tanggal: 06-10-2026

## Pemeriksaan
- Ketersediaan delapan tabel inti.
- Data layanan, jadwal, dan hubungan admin hasil seeder.
- Scope kosong dan pemisahan data berdasarkan gerai.
- Relasi booking, detail, pengguna, layanan, event, dan invoice.
- Unique slug, jadwal, antrean, event, dan invoice.
- FK pengguna booking.
- Snapshot transaksi setelah perubahan katalog.
- Soft delete layanan dan akses relasi historis.
- Pembatasan hard delete layanan yang dipakai booking.
- Cascade detail ketika booking dihapus secara fisik.
- Rollback data pengujian.

## Hasil aktual
Isi hasil perintah verifikasi dan pemeriksaan data sisa.
Jangan menulis lulus sebelum pemeriksaan berhasil.

## Batas pemeriksaan
Belum menguji seluruh kombinasi constraint atau perilaku fitur.
Kapasitas, konkurensi booking, otorisasi HTTP, webhook, dan aktivasi
langganan diuji saat fitur terkait dibangun.