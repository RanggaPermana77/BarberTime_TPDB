## 38. BT-014 — Laporan Transaksi Harian dan Bulanan
Tanggal: 21 Desember 2026

Implementasi:
- Menambahkan API dan halaman laporan transaksi untuk pengelola gerai.
- Menyediakan pilihan periode harian dan bulanan berdasarkan waktu pembayaran tervalidasi (paid_at) dalam WIB.
- Menampilkan ringkasan pembayaran utama, pembayaran booking dibatalkan, serta pembayaran yang memerlukan peninjauan secara terpisah.
- Menampilkan rekap setiap tanggal, termasuk tanggal tanpa transaksi, dan daftar transaksi dengan pagination.
- Membatasi data laporan berdasarkan gerai milik akun pengelola.
- Menambahkan navigasi laporan serta tampilan responsif dan kondisi kosong.

Pengujian:
- Build frontend berhasil.
- Rekap harian, bulanan, validasi periode, dan kondisi kosong sesuai.
- Akses tanpa login, akun pelanggan, dan pengelola dengan paket tidak aktif ditolak.
- Perubahan header dan parameter tidak memberikan akses ke laporan gerai lain.
- Tampilan mobile dan tautan detail booking sesuai.
- Perintah barbertime:verify-transaction-reports berhasil menguji batas waktu WIB, tahun kabisat, kategori pembayaran, pagination, isolasi gerai, dan pembacaan tanpa perubahan data booking.
- Data sementara pengujian dibatalkan menggunakan rollback.

Catatan:
- Laporan tidak mencakup invoice langganan gerai.
- Pembatalan booking tidak otomatis berarti pengembalian dana.