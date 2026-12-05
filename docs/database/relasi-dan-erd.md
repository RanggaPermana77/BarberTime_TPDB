# Relasi dan ERD Chen
## Cara membaca
Kotak = entitas; belah ketupat = relasi; elips = atribut; atribut PK digarisbawahi. `(min,max)` di dekat entitas menunjukkan jumlah partisipasi satu instance entitas dalam relasi tersebut. N berarti banyak.

[ERD keseluruhan](erd-chen.svg) menampilkan seluruh relasi dan atribut PK/FK. Atribut lengkap ditampilkan pada tiga diagram rinci; data dictionary menjadi daftar tipe dan constraint. Entitas yang diulang pada diagram rinci adalah tabel yang sama, bukan tabel baru.

| Entitas A | Relasi | Partisipasi A | Entitas B | Partisipasi B | Catatan |
|---|---|---|---|---|---|
| shops | mengaitkan | (0,N) | users | (0,1) | Satu gerai 0..N pengguna; satu pengguna 0..1 gerai. |
| shops | memiliki layanan | (0,N) | services | (1,1) | Satu gerai 0..N layanan; setiap layanan tepat satu gerai. |
| shops | mengatur jadwal | (0,7) | operational_schedules | (1,1) | Maksimal tujuh hari membutuhkan validasi weekday 1–7, selain unique. |
| shops | menerima | (0,N) | bookings | (1,1) | Setiap booking tepat satu gerai. |
| shops | ditagih | (0,N) | subscription_invoices | (1,1) | Setiap invoice tepat satu gerai. |
| users | memesan | (0,N) | bookings | (1,1) | Setiap booking tepat satu pengguna. |
| services | layanan utama | (0,N) | bookings | (1,1) | Kolom kompatibilitas bookings.service_id tetap wajib. |
| bookings | merinci | (1,N) | detail_bookings | (1,1) | Minimal satu detail adalah aturan konseptual/aplikasi; implementasi sekarang satu detail. |
| services | asal layanan | (0,N) | detail_bookings | (0,1) | Detail boleh tanpa layanan asal; snapshot tetap disimpan. |
| bookings | mencatat | (0,N) | payment_events | (1,1) | Setiap event tepat satu booking. |

## Diagram rinci

- [Gerai, akun, katalog, dan jadwal](erd-chen-gerai.svg).
- [Booking, rincian, dan event pembayaran](erd-chen-booking.svg).
- [Gerai dan invoice langganan](erd-chen-langganan.svg).

## Perbedaan konseptual dan constraint fisik

- Relasi booking–detail ditampilkan (1,N) sesuai UTS. FK hanya mengikat detail yang sudah ada; pembuatan booking beserta detail wajib satu transaksi.
- Partisipasi jadwal (0,7) membutuhkan weekday 1–7 pada aplikasi. TINYINT UNSIGNED saja masih menerima nilai di luar 1–7.
- Relasi gerai–pengguna tidak memberi UNIQUE pada users.shop_id. Aturan satu owner mengelola satu gerai berada pada aplikasi.
- Relasi tidak menjamin kesesuaian shop_id booking dengan gerai layanan.
- Tabel pendukung Laravel tidak dimasukkan dalam ERD bisnis ini.

## Source diagram

File `.dot` disertakan agar diagram dapat diedit dan dirender ulang dengan Graphviz. SVG dapat dibuka di browser tanpa instalasi Graphviz.
