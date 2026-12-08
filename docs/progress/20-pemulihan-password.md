# Pemulihan Password

Tanggal: 2026-12-08

## Perubahan
- Mengatur URL pemulihan berdasarkan APP_URL melalui AppServiceProvider.
- Menambahkan forgotPassword dan resetPassword pada AuthController.
- Menambahkan route pemulihan dengan CSRF dan pembatasan request.
- Membuat Recovery.jsx untuk meminta tautan dan menyimpan password baru.
- Menghubungkan halaman pemulihan melalui main.jsx.
- Menggunakan kembali CSS autentikasi.
- Menampilkan pesan keberhasilan dan tombol masuk setelah reset.

## Hasil pengujian
- Tautan pemulihan tersedia melalui log Laravel.
- Token pada tautan dapat dibaca setelah memperbaiki cara penyalinan.
- Password baru berhasil disimpan.
- Pesan keberhasilan dan tombol Masuk ke akun tampil.

## Kendala dan penyelesaian
Tautan dari log sempat tersalin tidak utuh atau berubah akibat
pemrosesan encoding. Cara ekstraksi tautan diperbaiki tanpa
mengubah validasi token pada backend.

## Pengujian tambahan
Isi hasil aktual jika sudah dilakukan:
- Password lama ditolak dan password baru diterima saat login:
- Token yang sudah dipakai ditolak:
- Respons email tidak terdaftar tetap bersifat umum:
- Konfirmasi password berbeda ditolak:
- Tampilan mobile:

## Batas tahap
- MAIL_MAILER menggunakan log, belum menguji pengiriman inbox.
- Tidak mengklaim logout seluruh perangkat dengan session driver file.
- Log, token pemulihan, password, dan .env tidak dimasukkan ke Git.