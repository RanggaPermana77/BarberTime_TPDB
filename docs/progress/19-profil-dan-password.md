# Akun — Profil dan Password

Tanggal: 2026-12-07

## Perubahan
- Menambahkan metode profile dan password pada AuthController.
- Menambahkan PATCH /api/profile dan PUT /api/profile/password
  dengan middleware auth.
- Memvalidasi email unik berdasarkan identitas pengguna dari session.
- Membatasi perubahan profil pada nama, email, dan telepon.
- Mengosongkan email_verified_at jika email berubah.
- Memerlukan password lama dan konfirmasi password baru.
- Menyimpan password melalui cast hashed.
- Memperbarui remember_token, session aktif, dan token CSRF.
- Membuat Account.jsx dan CSS responsif.
- Menghubungkan halaman /akun dan pembaruan pengguna ke main.jsx.

## Hasil pengujian
Pengguna melaporkan seluruh skenario berikut berhasil:
- Perubahan profil tersimpan dan bertahan setelah refresh.
- Email yang sudah digunakan akun lain ditolak.
- Password lama yang salah ditolak.
- Konfirmasi password baru yang berbeda ditolak.
- Password baru berhasil disimpan dan kolom password dikosongkan.
- Simpan profil setelah mengganti password tidak mengalami error CSRF.
- Setelah logout, password lama ditolak dan password baru diterima.
- Halaman /akun tanpa login meminta pengguna masuk.
- Login dari halaman Akun mengembalikan pengguna ke /akun.

## Batas pemeriksaan
- Pengujian dilakukan manual pada lingkungan lokal.
- Pengujian otomatis dan mobile belum dicatat pada tahap ini.
- Session menggunakan driver file; tidak mengklaim logout
  seluruh perangkat setelah perubahan password.
- Tidak ada perubahan schema database.
- Bagian ini belum termasuk enam fitur sprint khusus RPL.