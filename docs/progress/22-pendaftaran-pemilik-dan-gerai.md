# 22. Pendaftaran Pemilik dan Gerai

Tanggal: 2026-12-09

## Fitur terkait
BT-017 – Pendaftaran Owner dan Gerai.

Tahap ini menjadi prasyarat alur BT-016 –
Aktivasi dan Perpanjangan Paket Gerai.

## Tujuan
Menyediakan formulir pendaftaran akun pemilik dan gerai,
serta menghubungkannya dengan backend pendaftaran
yang telah disiapkan sebelumnya.

## Implementasi
- Menambahkan halaman /daftar-gerai.
- Membuat formulir data pemilik dan identitas gerai.
- Mengambil harga paket melalui API.
- Membentuk slug otomatis dari nama gerai.
- Menyediakan pengeditan slug dan pratinjau alamat halaman.
- Menambahkan konfirmasi dan pilihan tampilkan kata sandi.
- Menampilkan kesalahan validasi dari backend.
- Mengirim pendaftaran ke POST /api/subscriptions/register.
- Memperbarui kondisi login setelah pendaftaran berhasil.
- Menampilkan ringkasan gerai dan invoice pending.
- Menambahkan pengaturan tampilan responsif.

## File yang diubah
- resources/js/pages/ShopRegistration.jsx
- resources/css/shop-registration.css
- resources/js/main.jsx

## Hasil pengujian yang telah diverifikasi
Berdasarkan hasil pengujian dan screenshot pengguna:
- Pendaftaran berhasil menampilkan ringkasan gerai.
- Nama gerai dan slug sesuai data yang didaftarkan.
- Invoice dibuat dengan nilai Rp99.000 dan status pending.
- GET /api/subscriptions/current mengembalikan gerai
  milik pemilik yang sedang login.
- Status active bernilai false.
- subscription_until masih null.
- Akun pemilik tersimpan dengan role admin.
- shop_id akun pemilik sesuai dengan gerai baru.
- Terdapat tujuh jadwal awal untuk weekday 1 sampai 7.
- Seluruh jadwal awal gerai baru memiliki is_open 0.

## Pemeriksaan tambahan
Validasi input tidak sesuai dan tampilan layar kecil
dicatat sebagai lulus setelah diuji secara terpisah.

## Batas penyelesaian
Pendaftaran berhasil membuat akun pemilik, gerai,
jadwal awal, dan invoice menunggu pembayaran.

Tahap ini belum mengaktifkan paket.
Pembayaran, aktivasi, dan perpanjangan paket
dilanjutkan pada tahap berikutnya.

## Bukti
- Halaman pendaftaran berhasil.
- Respons API subscriptions/current.
- Data akun pemilik pada tabel users.
- Tujuh jadwal awal pada tabel operational_schedules.