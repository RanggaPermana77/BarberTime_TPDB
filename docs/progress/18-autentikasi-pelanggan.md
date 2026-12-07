# Autentikasi Pelanggan

Tanggal: 2026-12-07

## Perubahan
- Membuat AuthController untuk session, registrasi, login, dan logout.
- Menambahkan route autentikasi dengan pembatasan request.
- Menggunakan session cookie Laravel dan perlindungan CSRF.
- Menormalisasi email sebelum validasi.
- Membuat akun pelanggan dengan default role customer.
- Menyimpan password melalui cast hashed pada model User.
- Meregenerasi session setelah registrasi dan login.
- Mengakhiri session dan memperbarui CSRF saat logout.
- Membuat formulir registrasi dan login beserta CSS responsif.
- Menghubungkan session ke main.jsx dan navbar.
- Mempertahankan konteks gerai melalui komponen Link.

## Hasil yang sudah terlihat
- Formulir login dan registrasi tampil pada desktop.
- Navbar setelah masuk menampilkan Booking saya, Akun, dan Keluar.
- Tombol Masuk dan Buat akun tidak tampil ketika sudah login.

## Catatan pengujian alur
Isi hasil aktual masing-masing:
- Konfirmasi password berbeda:
- Registrasi berhasil:
- Role customer dan shop_id NULL pada akun baru:
- Session bertahan setelah refresh:
- Logout berhasil dan session menjadi null:
- Login dengan password salah:
- Login dengan password benar:
- Tampilan mobile:

## Batas tahap
Halaman akun, riwayat, dan pemulihan password belum dibuat.
Pengujian otomatis keamanan autentikasi belum dilakukan.