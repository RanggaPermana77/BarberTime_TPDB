# 26. Pembayaran dan Perpanjangan melalui Halaman Langganan

Tanggal: 2026-12-09

## Fitur terkait
BT-016 – Aktivasi dan Perpanjangan Paket Gerai.

## Implementasi
- Menghubungkan halaman langganan dengan API pembayaran.
- Menambahkan tombol untuk menyiapkan atau melanjutkan
  pembayaran melalui Midtrans Sandbox.
- Menambahkan tombol Periksa pembayaran pada invoice.
- Menampilkan pesan hasil pemeriksaan dan kegagalan.
- Memperbarui informasi langganan setelah pemeriksaan.
- Menonaktifkan tombol tindakan selama permintaan berlangsung.
- Memvalidasi alamat tujuan pembayaran Sandbox.
- Menambahkan scroll ke atas setelah pemeriksaan berhasil
  agar pesan hasil mudah terlihat.
- Menyesuaikan tombol dan tabel untuk layar kecil.
- Mengubah label paid_at menjadi Waktu verifikasi lunas.

## Hasil pengujian
Pengujian manual dikonfirmasi sesuai oleh pengguna:
- Pembayaran dapat dibuka melalui halaman tanpa Console.
- Pemeriksaan invoice lunas menampilkan pesan
  bahwa pembayaran sudah diverifikasi sebelumnya.
- Pembayaran perpanjangan berhasil disimulasikan.
- Invoice perpanjangan berubah menjadi Lunas.
- Periode baru dimulai dari akhir masa aktif sebelumnya.
- Masa aktif bertambah satu bulan kalender per invoice.
- Dua invoice perpanjangan menghasilkan periode berurutan:
  Januari–Februari dan Februari–Maret 2027.
- Pemeriksaan ulang invoice yang sama tidak menambah
  masa aktif lagi.
- Refresh mempertahankan status dan masa berlaku.
- Tampilan diuji pada ukuran 390 × 844.
- Kartu tersusun vertikal dan tombol tidak terpotong.
- Tabel dapat digeser di dalam kotaknya.
- Pemeriksaan pembayaran tetap berfungsi pada layar kecil.

## File terkait
- resources/js/pages/Subscription.jsx
- resources/css/subscription-current.css

## Batas penyelesaian
Alur pembayaran, verifikasi manual, aktivasi,
dan perpanjangan telah diuji melalui halaman langganan.

Muat ulang data hanya membaca informasi tersimpan.
Periksa pembayaran mengambil status dari Midtrans.

Webhook otomatis serta pengujian skenario negatif
dan akses invoice antar-gerai belum dinyatakan selesai
pada tahap ini.