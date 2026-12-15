# Progres 29 — BT-011 Manajemen Layanan Gerai

Tanggal: 15 Desember 2026
Sprint: 2 — Implementasi Manajemen Gerai

## Tujuan

Mengimplementasikan pengelolaan layanan oleh pemilik gerai,
meliputi melihat, menambah, mengubah, mengatur status aktif,
dan menghapus layanan menggunakan soft delete.

## Implementasi Backend

Menambahkan ManajemenLayananController dengan method:

- index(): menampilkan layanan milik gerai pemilik.
- store(): menambahkan layanan.
- update(): memperbarui informasi dan status layanan.
- destroy(): menghapus layanan melalui soft delete.
- validatedData(): memvalidasi data layanan.
- withOwnerShop(): memeriksa hak akses, status langganan,
  dan menetapkan konteks gerai.

Data gerai ditentukan dari akun pemilik yang sedang login.
Konteks ShopContext ditetapkan selama pemrosesan layanan
dan dikembalikan setelah proses selesai.

Model Service menggunakan trait BelongsToShop untuk
pembatasan data dan SoftDeletes untuk mempertahankan
baris layanan yang dihapus.

Validasi mencakup:

- Nama dan kategori wajib diisi, maksimal 255 karakter.
- Deskripsi wajib diisi, maksimal 10.000 karakter.
- Harga berupa bilangan bulat tidak negatif.
- Durasi berupa bilangan bulat minimal 1 menit.
- Status aktif dan penanda data contoh berupa boolean.
- shop_id, id, dan deleted_at tidak boleh dikirim
  sebagai bagian formulir pengelolaan.

## Endpoint API

| Metode | Endpoint | Fungsi |
|---|---|---|
| GET | /api/owner/services | Menampilkan layanan gerai |
| POST | /api/owner/services | Menambahkan layanan |
| PUT | /api/owner/services/{serviceId} | Memperbarui layanan |
| DELETE | /api/owner/services/{serviceId} | Menghapus layanan |

Endpoint memerlukan autentikasi, akun dengan peran admin
yang terhubung dengan gerai, dan paket gerai yang aktif.

## Implementasi Frontend

Menambahkan halaman ManajemenLayanan pada:

- /admin
- /admin/layanan

Halaman menyediakan:

- Identitas gerai dan jumlah layanan.
- Formulir tambah dan ubah layanan.
- Pengaturan harga, durasi, kategori, dan status aktif.
- Daftar layanan aktif maupun nonaktif.
- Pemberitahuan hasil penyimpanan dan penghapusan.
- Konfirmasi sebelum penghapusan.
- Tombol pembatalan perubahan dan muat ulang.
- Tampilan responsif untuk layar kecil.
- Pemberitahuan akses bagi tamu, pelanggan,
  dan pemilik dengan paket tidak aktif.

## Pengujian API

| Pengujian | Hasil |
|---|---|
| Melihat layanan gerai | HTTP 200 |
| Menolak harga negatif | HTTP 422 |
| Menambahkan layanan | HTTP 201 |
| Mengubah layanan dan menonaktifkannya | HTTP 200 |
| Menampilkan layanan nonaktif kepada pemilik | HTTP 200 |
| Menghapus layanan | HTTP 200 |
| Menghilangkan layanan terhapus dari daftar | Sesuai |
| Menolak perubahan layanan yang sudah dihapus | HTTP 404 |

Delapan pengujian pada Console menghasilkan nilai
sesuai: true.

Pemeriksaan database menunjukkan bahwa layanan uji
tetap tersimpan dengan deleted_at terisi, sehingga
penghapusan berjalan menggunakan soft delete.

## Pengujian Antarmuka

Pengujian mencakup penambahan layanan, perubahan harga
dan durasi, penonaktifan layanan, penyimpanan setelah
muat ulang, validasi formulir, pembatalan penghapusan,
penghapusan layanan, dan tampilan layar kecil.

## Pengujian Pembatasan Akses

| Kondisi | Hasil yang diperiksa |
|---|---|
| Tanpa login | API menolak dengan HTTP 401 |
| Login sebagai pelanggan | API menolak dengan HTTP 403 |
| Mengubah layanan gerai lain | API menolak dengan HTTP 404 |
| Pemilik dengan paket belum aktif | API menolak dengan HTTP 403 |

Pengujian antar-gerai menggunakan ID layanan yang
benar-benar tersedia pada gerai lain. Permintaan perubahan
dengan formulir kosong ditolak sebelum validasi data.

Pemilik dengan paket belum aktif tidak memperoleh
formulir pengelolaan dan diarahkan untuk memeriksa
langganan gerainya.

## File yang Ditambahkan

- app/Http/Controllers/ManajemenLayananController.php
- resources/js/pages/ManajemenLayanan.jsx
- resources/css/manajemen-layanan.css

## File yang Diubah

- routes/web.php
- resources/js/main.jsx

## Kendala dan Penyelesaian

PowerShell memblokir eksekusi npm.ps1 ketika menjalankan
npm run build. Build dijalankan menggunakan:

    npm.cmd run build

Halaman pengelolaan layanan berhasil ditampilkan setelah
build frontend.

## Bukti Dokumentasi

- Halaman awal pengelolaan layanan.
- Layanan berhasil ditambahkan.
- Hasil perubahan layanan menjadi nonaktif.
- Tampilan layar kecil.
- Tabel delapan hasil pengujian API.
- Data layanan dengan deleted_at terisi.
- Penolakan akses tanpa login dan akun pelanggan.
- Penolakan perubahan layanan gerai lain.
- Penolakan akses pemilik dengan paket belum aktif.

## Status

BT-011 telah diimplementasikan dan menjalani pengujian
manual yang dicatat di atas.

Pekerjaan berikutnya adalah BT-012 — Manajemen Jadwal
dan Slot Operasional Gerai.