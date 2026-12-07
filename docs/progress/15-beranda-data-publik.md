# Beranda dengan Data Publik

Tanggal: 2026-12-07

## Tujuan
Menampilkan beranda BarberTime menggunakan data gerai,
layanan, dan jadwal dari database melalui API Laravel.

## Perubahan
- Membuat helper api untuk permintaan JSON pada origin yang sama.
- Menambahkan format rupiah dan helper tautan konteks gerai.
- Membuat komponen Link, Busy, dan Notice.
- Membuat Home dengan hero, contoh tiket, menu layanan,
  dan jam operasional.
- Menambahkan CSS beranda dan breakpoint responsif.
- Menghubungkan main.jsx ke /api/services dan /api/meta.
- Mengisi nama gerai pada navbar dari respons API.
- Menampilkan pemberitahuan ketika langganan belum aktif.

## Penyesuaian referensi
- Tampilan mengikuti komponen dan CSS aktif ZIP.
- Teks contoh tiket mengikuti aturan terbaru:
  nomor antrean diterbitkan setelah pembayaran penuh tervalidasi.
- A001 merupakan contoh visual, bukan nomor transaksi.

## Hasil pemeriksaan
- Beranda desktop berhasil tampil.
- Empat layanan contoh muncul dengan harga dan durasi sesuai seeder.
- Jadwal Senin–Minggu tampil 09:00–18:00.
- Pemberitahuan gerai belum aktif tampil sesuai respons API.
- Navbar dan footer tetap tampil.

## Pemeriksaan yang belum dicatat
- Responsivitas beranda lengkap pada mobile.
- Kondisi loading, error/retry, dan katalog kosong.

## Batas tahap
Halaman katalog, detail layanan, booking, dan autentikasi
belum diimplementasikan.
Tidak ada perubahan schema atau data bisnis.
Bagian ini belum termasuk enam fitur sprint khusus RPL.
Kesamaan seluruh website dengan referensi belum diverifikasi.