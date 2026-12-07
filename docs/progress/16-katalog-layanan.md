# Katalog Layanan Pelanggan

Tanggal: 2026-12-07

## Perubahan
- Membuat halaman Catalogue pada URL /layanan.
- Menggunakan ulang ServiceList dari Home.
- Menghubungkan pemilihan halaman React berdasarkan URL.
- Menambahkan route pemuat React untuk URL frontend,
  dengan pengecualian /api dan turunannya.
- Menggunakan data layanan dari API publik yang sudah tersedia.
- Menampilkan halaman tidak ditemukan untuk URL yang belum dibuat.

## Hasil pemeriksaan
- Halaman /layanan berhasil tampil pada desktop.
- Judul dan deskripsi katalog tampil.
- Empat layanan contoh muncul beserta harga dan durasi.
- Tombol Detail layanan tersedia.
- Navbar, footer, dan pemberitahuan gerai tetap tampil.

## Pemeriksaan lanjutan
- Refresh langsung pada /layanan: isi hasil aktual.
- Tampilan mobile: isi hasil aktual jika sudah diuji.

## Batas tahap
Halaman detail layanan belum dibuat.
Tidak ada perubahan schema atau data database.
Katalog pelanggan ini belum termasuk BT-011 Manajemen
Layanan Gerai oleh admin.