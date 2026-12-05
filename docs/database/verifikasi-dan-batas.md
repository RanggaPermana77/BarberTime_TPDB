# Verifikasi dan batas penyelesaian database

## Bukti dan status

Pengguna melaporkan pemeriksaan `barbertime:verify-database` dan langkah terkait telah sesuai. Penulis dokumentasi tidak menjalankan perintah tersebut pada komputer Windows pengguna. Screenshot/output asli tetap menjadi bukti eksekusi; hasil lulus di sini bukan klaim pengujian independen.

| Pemeriksaan pada perintah verifikasi | Cakupan |
|---|---|
| Delapan tabel tersedia | Keberadaan tabel, bukan pembandingan otomatis semua kolom |
| Data awal | Empat layanan dengan harga/durasi/sample, tujuh hari berbeda, admin terkait gerai |
| Scope gerai | Query tanpa konteks, pemisahan layanan/jadwal/booking, riwayat melalui relasi |
| Pembuatan data | Menolak pembuatan layanan tanpa konteks |
| Relasi Eloquent | Booking–gerai–pengguna–layanan–detail; event–booking; invoice–gerai |
| Unique | Slug, hari per gerai, antrean per gerai/tanggal, status event per booking, kode invoice |
| FK | Menolak pengguna booking yang tidak ada; membatasi hard delete layanan yang masih dirujuk booking |
| Snapshot | Perubahan katalog tidak mengubah detail dan nominal booking yang sudah disalin |
| Soft delete | Katalog biasa menyembunyikan layanan; relasi historis tetap dapat membaca; FK detail tidak menjadi NULL |
| Cascade | Detail terhapus saat booking dihapus secara fisik setelah event dilepas |
| Rollback | Gerai, booking, dan invoice uji tidak tertinggal |

## Pemeriksaan struktur akhir

Jalankan `pemeriksaan-schema.sql` melalui tab Query aplikasi database pada `barbertime_tpdb`. Script membaca metadata dan indikator integritas tanpa mengubah data bisnis.

Cocokkan keluaran dengan data-dictionary.md. Perhatikan NULL, default, unsigned, index, FK, serta DELETE_RULE detail. SQL tersebut menampilkan keadaan aktual dan tidak otomatis memberi label PASS untuk setiap field.

Tidak semua kombinasi constraint telah diuji lewat operasi gagal. Contohnya unique users.email/bookings.code, semua FK, serta hard delete yang berhasil men-trigger SET NULL pada detail belum diuji satu per satu oleh command. Aturan SET NULL dapat diperiksa pada metadata. Jangan menyatakan semua skenario constraint sudah diuji.

## Batas rollback

Perintah verifikasi menggunakan transaksi dan tidak menjalankan DDL. Seluruh penulisan data uji di-rollback pada blok finally. Angka AUTO_INCREMENT dapat meloncat setelah rollback. Tidak ada pemanggilan gateway, pengiriman email, atau aktivasi langganan.

## Belum diuji sebagai fitur

Kapasitas/locking konkurensi, booking yang kedaluwarsa, otorisasi HTTP, signature webhook, pembayaran terlambat, idempotensi gateway, email, langganan, laporan, dan CSV belum selesai. Membuat contoh booking/detail dalam command hanya menguji fondasi penyimpanan, bukan implementasi BookingService produksi.

## Status akhir yang boleh digunakan

“Fondasi database BarberTime telah dibuat: delapan tabel inti, constraint, model, relasi Eloquent, konteks gerai, seeder, serta pemeriksaan database. Perilaku fitur dan pengujian integrasi dilanjutkan pada tahap aplikasi.”

Hindari pernyataan bahwa seluruh website atau seluruh aturan bisnis sudah selesai/identik dengan referensi.

## Bukti yang perlu disimpan

- migrate:status seluruh migration Ran.
- SHOW CREATE TABLE / metadata struktur delapan tabel.
- Data gerai bawaan, admin tanpa password, empat layanan, dan tujuh jadwal.
- Hasil command verifikasi, pemeriksaan sisa data uji 0, dan commit/push.

Gunakan tanggal eksekusi sebenarnya pada catatan progres. Jangan mengubah tanggal sistem atau memalsukan hasil.
