# Progres 30 — BT-012 Manajemen Jadwal dan Slot Operasional Gerai

Tanggal: 15 Desember 2026
Sprint: 2 — Implementasi Manajemen Gerai

## Tujuan

Mengimplementasikan pengelolaan jadwal mingguan oleh
pemilik gerai dan perhitungan ketersediaan slot berdasarkan
jam operasional, durasi layanan, kapasitas, dan booking.

## Implementasi Backend

Menambahkan ManajemenJadwalController untuk mengambil
dan memperbarui tujuh jadwal operasional gerai.

Pengelolaan jadwal mencakup:

- Status buka atau tutup setiap hari.
- Jam buka dan jam tutup.
- Kapasitas pelayanan bersamaan.
- Penyimpanan tujuh jadwal dalam satu transaksi database.
- Penetapan konteks gerai berdasarkan akun pemilik.
- Pemeriksaan hak akses dan status langganan.

Validasi yang diterapkan:

- Jadwal harus mencakup tujuh hari.
- Kode hari harus 1–7 dan tidak boleh duplikat.
- Jam menggunakan format HH:mm.
- Pada hari buka, jam tutup harus setelah jam buka.
- Kapasitas berupa bilangan bulat antara 1–255.
- Status buka atau tutup berupa boolean.
- shop_id tidak boleh ditentukan melalui formulir.

Jam operasional menggunakan rentang dalam hari yang sama.

## Perhitungan Slot

Menambahkan SlotAvailabilityService dengan ketentuan:

- Tanggal dan jam menggunakan Asia/Jakarta atau WIB.
- Pilihan tanggal dari hari ini sampai 30 hari ke depan.
- Pilihan jam mulai ditawarkan setiap 15 menit.
- Waktu selesai mengikuti durasi layanan.
- Layanan harus aktif dan berasal dari gerai yang dipilih.
- Hari tutup tidak menghasilkan slot.
- Jam mulai yang sudah lewat tidak ditawarkan.
- Pelayanan harus selesai sebelum atau tepat saat jam tutup.
- Kapasitas berlaku bersama untuk seluruh layanan gerai.
- Booking pending yang belum kedaluwarsa memakai kapasitas.
- Booking pending yang telah kedaluwarsa melepas kapasitas.
- Booking lunas memakai kapasitas selama interval kunjungannya.
- Booking berstatus cancelled atau expired tidak dihitung.
- Booking yang selesai tepat saat booking lain dimulai
  tidak dihitung sebagai pelayanan bersamaan.

Perhitungan menggunakan jumlah booking maksimum yang
berlangsung bersamaan selama interval calon slot.

Slot dihitung saat diminta dan tidak disimpan sebagai
tabel tersendiri.

## Endpoint API

| Metode | Endpoint | Fungsi |
|---|---|---|
| GET | /api/owner/schedules | Mengambil jadwal gerai pemilik |
| PUT | /api/owner/schedules | Memperbarui tujuh jadwal |
| GET | /api/slots | Menghitung ketersediaan slot |

Endpoint pengelolaan jadwal memerlukan autentikasi,
peran admin yang terhubung dengan gerai, dan paket aktif.

Endpoint slot dapat diakses calon pelanggan tanpa login,
dengan tetap memeriksa gerai dan layanan yang dipilih.

## Implementasi Frontend

Menambahkan halaman:

    /admin/jadwal

Halaman menyediakan:

- Tujuh kartu jadwal Senin sampai Minggu.
- Pengaturan buka/tutup, jam, dan kapasitas.
- Penyimpanan jadwal dan pembatalan perubahan.
- Penanda perubahan yang belum disimpan.
- Pratinjau slot berdasarkan layanan aktif dan tanggal.
- Informasi waktu pelayanan, sisa kapasitas, dan slot penuh.
- Pemberitahuan hari tutup dan kegagalan proses.
- Tampilan responsif untuk layar kecil.

Pratinjau dinonaktifkan jika perubahan jadwal belum disimpan.
Tautan Jadwal gerai ditambahkan pada halaman layanan.

## Pengujian Jadwal dan Slot

Pengujian melalui Console mencakup:

- Pengambilan tujuh jadwal awal.
- Penyimpanan jadwal hari buka.
- Pemeriksaan perubahan melalui pengambilan ulang.
- Perhitungan tujuh pilihan jam untuk layanan 30 menit
  pada jadwal 09.00–11.00.
- Pemeriksaan batas awal dan akhir pelayanan.
- Pengembalian jadwal awal setelah pengujian.

Ketujuh pemeriksaan menghasilkan sesuai: true.

## Pengujian Validasi

Delapan permintaan berikut ditolak dengan HTTP 422:

- Jam tutup sebelum jam buka.
- Jam buka dan tutup yang sama pada hari buka.
- Format jam tidak valid.
- Kapasitas nol.
- Kapasitas melebihi 255.
- Jadwal kurang dari tujuh hari.
- Hari duplikat.
- shop_id dikirim melalui formulir.

Pemeriksaan tambahan menunjukkan data jadwal tidak berubah
setelah permintaan ditolak. Seluruh sembilan pemeriksaan
menghasilkan sesuai: true.

## Pengujian Kapasitas

Menambahkan perintah:

    php artisan barbertime:verify-slots

Perintah menjalankan 12 pemeriksaan menggunakan data
sementara dalam transaksi database:

1. Kapasitas tersedia ketika belum ada booking.
2. Pending belum kedaluwarsa menahan kapasitas.
3. Booking yang berakhir tidak menghalangi booking berikutnya.
4. Pending kedaluwarsa melepas kapasitas.
5. Booking lunas tetap memakai kapasitas.
6. Booking dibatalkan tidak memakai kapasitas.
7. Kapasitas dua dengan satu booking menyisakan satu.
8. Layanan berbeda memakai kapasitas gerai yang sama.
9. Kapasitas kembali setelah booking selesai.
10. Booking berurutan tidak dihitung bersamaan.
11. Durasi melebihi jam operasional tidak menghasilkan slot.
12. Hari tutup tidak menghasilkan slot.

Seluruh pemeriksaan berstatus LULUS.
Transaksi dibatalkan setelah selesai sehingga data sementara
tidak tersimpan.

## Pengujian Antarmuka

Pengujian manual mencakup penyimpanan jadwal,
persistensi setelah muat ulang, pratinjau hari buka,
pembatalan perubahan, pratinjau hari tutup,
dan penggunaan pada layar kecil.

## Pengujian Pembatasan Akses

| Kondisi | Hasil |
|---|---|
| Tanpa login, GET dan PUT jadwal | HTTP 401 |
| Akun pelanggan, GET dan PUT jadwal | HTTP 403 |
| Pemilik dengan paket tidak aktif, GET dan PUT jadwal | HTTP 403 |
| Header menunjuk gerai lain | Tetap mengambil jadwal gerai pemilik |
| shop_id gerai lain dikirim melalui formulir | HTTP 422 |

Pada pengujian header gerai lain, seluruh jadwal yang
dikembalikan tetap memiliki shop_id milik akun pemilik.

## File yang Ditambahkan

- app/Http/Controllers/ManajemenJadwalController.php
- app/Services/SlotAvailabilityService.php
- app/Console/Commands/VerifySlotAvailability.php
- resources/js/pages/ManajemenJadwal.jsx
- resources/css/manajemen-jadwal.css

## File yang Diubah

- app/Http/Controllers/BookingController.php
- routes/web.php
- resources/js/main.jsx
- resources/js/pages/ManajemenLayanan.jsx

## Verifikasi Build

Frontend berhasil dibangun menggunakan:

    npm.cmd run build

## Bukti Dokumentasi

- Jadwal mingguan pada desktop dan layar kecil.
- Pemberitahuan penyimpanan jadwal.
- Pratinjau slot pada hari buka dan hari tutup.
- Hasil pengujian jadwal dan validasi melalui Console.
- Hasil 12 pemeriksaan kapasitas pada terminal.
- Penolakan akses tanpa login dan akun pelanggan.
- Penolakan akses pemilik dengan paket tidak aktif.
- Hasil pengujian pembatasan gerai.

## Status dan Batas Pekerjaan

BT-012 telah diimplementasikan dan menjalani pengujian
yang dicatat di atas.

Pratinjau slot belum membuat atau menahan booking.
Pembuatan booking serta pemeriksaan ulang kapasitas
di dalam transaksi dilanjutkan pada BT-005.