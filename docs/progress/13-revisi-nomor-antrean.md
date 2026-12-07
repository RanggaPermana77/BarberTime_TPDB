# Revisi Database — Nomor Antrean

Tanggal: 07-12-2026

## Acuan
Ketentuan terbaru PDF UTS TPDB:
nomor antrean diterbitkan pada BT-006 setelah pembayaran penuh
tervalidasi, bukan ketika booking sementara dibuat pada BT-005.

## Perubahan
- Membuat bookings.queue_number nullable.
- Mempertahankan tipe unsigned integer.
- Mempertahankan unique gerai, tanggal, dan nomor antrean.
- Memperbarui data dictionary dan pemetaan referensi.
- Tidak mengganti nomor pada data yang sudah ada.

## Pengujian
Isi hasil aktual migration, metadata kolom, pemeriksaan index,
dan command verifikasi database.

## Status
Persiapan schema selesai setelah pengujian berhasil.
Logika booking dan penerbitan nomor belum diimplementasikan.