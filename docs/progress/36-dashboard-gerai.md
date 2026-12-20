# Progres 36 — BT-010 Dashboard Gerai

Tanggal: 20 Desember 2026

## Tujuan

Menampilkan ringkasan booking, antrean terkonfirmasi,
dan pembayaran pelanggan pada gerai pengelola.

## Implementasi Backend

- Menambahkan DashboardController.
- Menambahkan endpoint GET /api/owner/dashboard.
- Membatasi akses pada pengelola dengan gerai valid
  dan paket gerai aktif.
- Menentukan gerai berdasarkan shop_id akun pengelola.
- Mengabaikan header gerai lain sebagai penentu pemilik data.
- Menolak parameter shop_id dan user_id.
- Memvalidasi tanggal ringkasan.
- Menggunakan tanggal hari ini dalam WIB sebagai nilai awal.
- Membatasi setiap daftar dashboard maksimal sepuluh baris.
- Menghitung agregat ringkasan dari seluruh data yang sesuai,
  bukan hanya sepuluh baris yang ditampilkan.
- Mengambil nama layanan dari snapshot booking.
- Tidak menyertakan token Snap pada respons daftar.
- Tidak mengubah status booking ketika dashboard dibaca.

## Dasar Perhitungan

### Booking Kunjungan

Booking dihitung berdasarkan booking_date pada gerai pengelola.

Ringkasan mencakup:
- Total booking.
- Menunggu pembayaran yang belum kedaluwarsa.
- Terkonfirmasi.
- Selesai.
- Dibatalkan.
- Kedaluwarsa.
- Memerlukan peninjauan.

Booking pending yang telah melewati expires_at ditampilkan
sebagai kedaluwarsa tanpa mengubah status database.

### Antrean Terkonfirmasi

Antrean mencakup booking:
- Berstatus confirmed.
- Memiliki payment_status paid.
- Memiliki nomor antrean.
- Memiliki tanggal kunjungan sesuai tanggal pilihan.

Daftar diurutkan berdasarkan jadwal kunjungan,
kemudian nomor antrean dan ID.

### Pembayaran Terverifikasi

Pembayaran dihitung berdasarkan paid_at pada tanggal pilihan
dalam WIB, dengan batas awal hari termasuk dan awal hari
berikutnya tidak termasuk.

Data yang dihitung:
- Berasal dari gerai pengelola.
- Memiliki payment_status paid.
- Memiliki status confirmed atau completed.

Nominal menggunakan payment_amount.
Booking dibatalkan atau dalam peninjauan tidak dimasukkan.
Invoice paket langganan tidak termasuk pembayaran pelanggan.

Tanggal pembayaran dapat berbeda dari tanggal kunjungan.

## Implementasi Antarmuka

- Menambahkan Dashboard.jsx.
- Menambahkan dashboard.css.
- Menghubungkan /admin ke komponen Dashboard.
- Mempertahankan manajemen layanan pada /admin/layanan.
- Menampilkan identitas gerai dan masa aktif paket.
- Menambahkan filter tanggal dan tombol Tampilkan.
- Menambahkan tombol Muat ulang.
- Menampilkan kartu ringkasan dan rincian status booking.
- Menampilkan tabel booking, antrean, dan pembayaran.
- Menampilkan kondisi kosong pada tanggal tanpa data.
- Menampilkan pesan pembatasan akses.
- Menyediakan tautan layanan, jadwal, dan langganan gerai.
- Menampilkan waktu dalam WIB.
- Menampilkan waktu pembaruan data.

## Endpoint

| Method | Endpoint | Fungsi |
| --- | --- | --- |
| GET | /api/owner/dashboard | Ringkasan tanggal hari ini dalam WIB |
| GET | /api/owner/dashboard?date=2026-12-20 | Ringkasan tanggal pilihan |

## Pengujian Manual

### Data dan Filter Tanggal

- Dashboard berhasil mengambil data dengan HTTP 200.
- Gerai sesuai akun pengelola.
- Jumlah booking dan informasi daftar sesuai hasil SQL.
- Antrean sesuai booking terkonfirmasi yang lunas
  dan memiliki nomor antrean.
- Pembayaran ditampilkan berdasarkan tanggal verifikasi.
- Pembayaran dengan tanggal kunjungan berbeda tetap mengikuti
  tanggal paid_at untuk ringkasan pembayaran.
- Tanggal tanpa data menampilkan nilai nol dan daftar kosong.
- Navigasi menuju layanan, jadwal, dan langganan berfungsi.
- Menu Pengelola membuka dashboard.

### Pembatasan Akses

| Kondisi | Hasil |
| --- | --- |
| Tanpa login | HTTP 401 |
| Akun pelanggan | HTTP 403 |
| Pengelola dengan paket tidak aktif | HTTP 403 |
| Pengelola dengan paket aktif | HTTP 200 |
| Header gerai lain | Tetap menampilkan gerai akun pengelola |
| Parameter shop_id | HTTP 422 |
| Parameter user_id | HTTP 422 |
| Tanggal tidak valid | HTTP 422 |

Halaman tanpa login menampilkan permintaan masuk.
Pelanggan mendapat pemberitahuan dashboard khusus pengelola.
Paket tidak aktif mendapat pesan pembatasan dan tautan
menuju langganan.

### Tampilan Layar Kecil

Pengujian dilakukan pada ukuran 390 × 844.

- Judul, identitas gerai, dan kartu ringkasan terbaca.
- Filter tanggal dan tombol Tampilkan dapat digunakan.
- Halaman tidak melebar ke samping.
- Tabel dapat digeser di dalam kotaknya.
- Tombol Muat ulang berfungsi.
- Menu dan tautan pengelolaan dapat digunakan.
- Nominal serta tabel pembayaran terbaca.

Seluruh pengujian manual di atas sesuai hasil yang diharapkan.

## Pengujian Otomatis

Menambahkan perintah:

php artisan barbertime:verify-dashboard

Pengujian menggunakan data sementara untuk memeriksa:

1. Gerai dashboard mengikuti akun pengelola.
2. Periode menggunakan tanggal dan timezone WIB.
3. Jumlah booking berdasarkan tanggal kunjungan.
4. Pemisahan pending aktif dan kedaluwarsa.
5. Perhitungan status booking.
6. Antrean hanya mengambil confirmed dan paid.
7. Nominal pembayaran sesuai periode verifikasi.
8. Batas awal dan akhir hari pembayaran.
9. Pemisahan tanggal pembayaran dan tanggal kunjungan.
10. Booking gerai lain tidak masuk daftar.
11. Header dan konteks gerai lain tidak mengganti ringkasan.
12. Pending lewat batas ditampilkan kedaluwarsa.
13. Pembacaan tidak mengubah status database.
14. Tanggal tanpa data menghasilkan nol dan daftar kosong.
15. Ketiga daftar dibatasi maksimal sepuluh baris.
16. Ringkasan tetap menghitung seluruh data yang sesuai.
17. Daftar tidak memuat snap_token atau user_id.

Seluruh pemeriksaan berstatus LULUS.
Transaksi dibatalkan sehingga data sementara tidak disimpan.
Tidak ada pembayaran Midtrans atau pengiriman email.

Pengujian command memanggil controller secara langsung.
Autentikasi dan middleware diuji terpisah melalui browser.

## Pemeriksaan Teknis

- Pemeriksaan sintaks PHP berhasil.
- Route dashboard terdaftar.
- Build frontend berhasil.
- Tampilan desktop dan layar kecil diperiksa.

## Bukti Dokumentasi

- Respons API dan ringkasan pada Console.
- Halaman dashboard berisi data.
- Filter tanggal dan perbandingan dengan SQL.
- Pembayaran berdasarkan tanggal verifikasi.
- Kondisi tanpa data.
- Penolakan akses tanpa login dan akun pelanggan.
- Penolakan paket gerai tidak aktif.
- Pengujian pemisahan data antar gerai.
- Hasil pengujian otomatis pada Terminal.
- Tampilan ukuran 390 × 844.

## Status dan Batas Pekerjaan

BT-010 telah diimplementasikan dan menjalani pengujian
yang dicatat di atas.

Dashboard bersifat hanya baca. Pengubahan status booking
dan antrean dilanjutkan pada BT-013.

Ringkasan pembayaran merupakan agregat booking yang memenuhi
ketentuan saat dashboard dibaca, bukan laporan akuntansi
atau catatan pengembalian dana.

Data diperbarui melalui filter tanggal atau tombol Muat ulang;
dashboard belum menggunakan pembaruan waktu nyata.