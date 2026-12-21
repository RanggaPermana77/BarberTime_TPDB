# 39. BT-015 — Manajemen Profil Gerai

Tanggal: 21 Desember 2026

## Implementasi

- Menambahkan API untuk membaca dan memperbarui profil gerai milik pengelola.
- Menambahkan halaman Profil Gerai beserta navigasinya.
- Menyediakan formulir perubahan nama dan alamat dengan validasi.
- Memperbarui nama gerai pada header setelah penyimpanan berhasil.
- Menampilkan tautan booking dan mempertahankan slug agar tautan tetap berlaku.
- Membatasi perubahan berdasarkan gerai yang terhubung dengan akun pengelola.
- Mengizinkan pengelolaan profil ketika paket gerai tidak aktif.
- Menggunakan tabel shops yang sudah tersedia tanpa migration baru.

## Pengujian

- Pemeriksaan sintaks PHP dan build frontend berhasil.
- Pembacaan, penyimpanan, dan validasi profil melalui API berhasil.
- Perubahan profil tetap tersimpan setelah halaman dimuat ulang.
- Nama dan alamat terbaru terbaca melalui API publik dan halaman booking gerai.
- Tampilan halaman diperiksa pada ukuran mobile.
- Akses tanpa login ditolak dengan HTTP 401.
- Akses akun pelanggan ditolak dengan HTTP 403.
- Pengelola dengan paket tidak aktif tetap dapat membaca dan menyimpan profil.
- Header X-BarberTime-Shop milik gerai lain tidak mengalihkan pembacaan atau penyimpanan profil.
- Perintah barbertime:verify-shop-profile berhasil memeriksa perubahan profil, validasi, isolasi antar gerai, serta perlindungan identitas dan masa aktif paket.
- Data sementara pengujian dibatalkan menggunakan rollback.

## Hasil

Implementasi dan pengujian BT-015 selesai. Perubahan profil hanya
memperbarui nama dan alamat gerai milik pengelola, dengan slug,
masa aktif paket, dan relasi akun tetap dipertahankan.