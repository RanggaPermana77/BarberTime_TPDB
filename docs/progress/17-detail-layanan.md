# Detail Layanan Pelanggan

Tanggal: 2026-12-07

## Perubahan
- Membuat komponen ServiceDetail.
- Menghubungkan URL /layanan/{id} pada main.jsx.
- Mengambil informasi layanan dari katalog API aktif.
- Menampilkan nama, kategori, deskripsi, durasi, dan harga.
- Menampilkan ringkasan pembayaran penuh 100%.
- Menambahkan CSS detail dengan susunan responsif.
- Menyediakan kondisi layanan tidak tersedia.
- Menyiapkan tautan booking dengan parameter service.

## Hasil pemeriksaan
- Detail Classic Haircut berhasil tampil pada desktop.
- Durasi tampil 30 menit.
- Harga dan pembayaran penuh tampil Rp45.000.
- Sisa setelah pembayaran tampil Rp0.
- Refresh pada /layanan/1 tetap menampilkan detail.

## Pemeriksaan lanjutan
- Detail layanan lain: isi hasil aktual jika sudah diuji.
- ID tidak tersedia: isi hasil aktual jika sudah diuji.
- Tampilan mobile: isi hasil aktual jika sudah diuji.

## Batas tahap
Belum membuat booking atau melakukan pembayaran.
Harga transaksi tetap harus dihitung backend saat booking.
Tidak ada perubahan schema atau data database.
Belum termasuk implementasi BT-005 atau BT-006.