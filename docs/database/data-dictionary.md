# Data Dictionary BarberTime
Dokumen ini menjelaskan schema pembangunan ulang yang ditulis melalui migration dalam sesi pengerjaan. Cocokkan dengan `SHOW CREATE TABLE` pada MySQL sebelum menyebutnya sebagai hasil audit langsung server.
## Konvensi
- ID: BIGINT UNSIGNED, PK, AUTO_INCREMENT.
- Kolom `NULL = Tidak` wajib diisi, kecuali memiliki default.
- Tanda — pada default berarti tidak ada default eksplisit dalam migration. Kolom nullable dapat bernilai NULL.
- Semua created_at dan updated_at adalah TIMESTAMP nullable.
- BOOLEAN dapat ditampilkan MySQL sebagai TINYINT(1).
- FK menyediakan index pendukung sesuai kebutuhan MySQL. Nama index/FK aktual dilihat melalui SHOW CREATE TABLE / SHOW INDEX.
- FK tanpa aksi eksplisit tidak melakukan cascade/set null; MySQL menolak operasi yang melanggar referensi.
- Tidak ada CHECK yang diklaim untuk nilai hari, status, harga total, atau subtotal. Validasi aplikasi tetap diperlukan.
## shops
| Kolom | Tipe | NULL | Default eksplisit | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK; AUTO_INCREMENT |
| `name` | VARCHAR(255) | Tidak | — | Nama gerai |
| `slug` | VARCHAR(255) | Tidak | — | UNIQUE; tautan gerai |
| `address` | TEXT | Tidak | — | Alamat gerai |
| `subscription_until` | TIMESTAMP | Ya | — | Batas masa aktif langganan |
| `created_at` | TIMESTAMP | Ya | — | Waktu dibuat |
| `updated_at` | TIMESTAMP | Ya | — | Waktu diubah |

Constraint/index:

- `PRIMARY KEY (id)`
- `UNIQUE (slug)`

## users
| Kolom | Tipe | NULL | Default eksplisit | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK; AUTO_INCREMENT |
| `shop_id` | BIGINT UNSIGNED | Ya | — | FK → shops.id |
| `name` | VARCHAR(255) | Tidak | — | — |
| `email` | VARCHAR(255) | Tidak | — | UNIQUE; akun lintas gerai |
| `email_verified_at` | TIMESTAMP | Ya | — | — |
| `password` | VARCHAR(255) | Tidak | — | Hash; bukan plaintext |
| `remember_token` | VARCHAR(100) | Ya | — | — |
| `phone` | VARCHAR(25) | Ya | — | — |
| `role` | VARCHAR(255) | Tidak | 'customer' | customer atau admin; owner memakai admin |
| `created_at` | TIMESTAMP | Ya | — | Waktu dibuat |
| `updated_at` | TIMESTAMP | Ya | — | Waktu diubah |

Constraint/index:

- `PRIMARY KEY (id)`
- `UNIQUE (email)`
- `FOREIGN KEY (shop_id) REFERENCES shops(id); nullable; tanpa UNIQUE pada shop_id`

## services
| Kolom | Tipe | NULL | Default eksplisit | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK; AUTO_INCREMENT |
| `shop_id` | BIGINT UNSIGNED | Tidak | — | FK → shops.id |
| `name` | VARCHAR(255) | Tidak | — | — |
| `description` | TEXT | Tidak | — | — |
| `price` | INT UNSIGNED | Tidak | — | Rupiah |
| `duration` | INT UNSIGNED | Tidak | — | Menit; kelipatan 30 divalidasi aplikasi |
| `category` | VARCHAR(255) | Tidak | 'Potong rambut' | — |
| `active` | BOOLEAN | Tidak | TRUE | — |
| `sample` | BOOLEAN | Tidak | FALSE | Penanda layanan contoh |
| `deleted_at` | TIMESTAMP | Ya | — | Soft delete |
| `created_at` | TIMESTAMP | Ya | — | Waktu dibuat |
| `updated_at` | TIMESTAMP | Ya | — | Waktu diubah |

Constraint/index:

- `PRIMARY KEY (id)`
- `FOREIGN KEY (shop_id) REFERENCES shops(id)`

## operational_schedules
| Kolom | Tipe | NULL | Default eksplisit | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK; AUTO_INCREMENT |
| `shop_id` | BIGINT UNSIGNED | Tidak | — | FK → shops.id |
| `weekday` | TINYINT UNSIGNED | Tidak | — | 1–7; validasi aplikasi |
| `opens_at` | VARCHAR(5) | Tidak | — | HH:mm |
| `closes_at` | VARCHAR(5) | Tidak | — | HH:mm |
| `capacity` | TINYINT UNSIGNED | Tidak | 1 | — |
| `is_open` | BOOLEAN | Tidak | TRUE | — |
| `created_at` | TIMESTAMP | Ya | — | Waktu dibuat |
| `updated_at` | TIMESTAMP | Ya | — | Waktu diubah |

Constraint/index:

- `PRIMARY KEY (id)`
- `FOREIGN KEY (shop_id) REFERENCES shops(id)`
- `UNIQUE (shop_id, weekday)`

## bookings
| Kolom | Tipe | NULL | Default eksplisit | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK; AUTO_INCREMENT |
| `shop_id` | BIGINT UNSIGNED | Tidak | — | FK → shops.id |
| `user_id` | BIGINT UNSIGNED | Tidak | — | FK → users.id |
| `service_id` | BIGINT UNSIGNED | Tidak | — | FK → services.id; Wajib; kompatibilitas layanan utama |
| `code` | VARCHAR(255) | Tidak | — | UNIQUE; awalan BT- di aplikasi |
| `booking_date` | DATE | Tidak | — | INDEX |
| `starts_at` | DATETIME | Tidak | — | — |
| `ends_at` | DATETIME | Tidak | — | — |
| `queue_number` | INT UNSIGNED | Ya | — | NULL sebelum pembayaran penuh tervalidasi; nomor diterbitkan pada BT-006 |
| `service_name` | VARCHAR(255) | Tidak | — | Snapshot/kompatibilitas layanan utama |
| `total` | INT UNSIGNED | Tidak | — | Total transaksi rupiah |
| `payment_amount` | INT UNSIGNED | Tidak | — | Booking baru = total; bukan deposit |
| `status` | VARCHAR(255) | Tidak | 'pending' | — |
| `payment_status` | VARCHAR(255) | Tidak | 'unpaid' | — |
| `expires_at` | DATETIME | Tidak | — | Batas hold; 15 menit ditetapkan aplikasi |
| `paid_at` | DATETIME | Ya | — | — |
| `snap_token` | VARCHAR(255) | Ya | — | — |
| `email_status` | VARCHAR(255) | Tidak | 'pending' | — |
| `email_sent_at` | DATETIME | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | Waktu dibuat |
| `updated_at` | TIMESTAMP | Ya | — | Waktu diubah |

Constraint/index:

- `PRIMARY KEY (id)`
- `FOREIGN KEY (shop_id) REFERENCES shops(id)`
- `FOREIGN KEY (user_id) REFERENCES users(id)`
- `FOREIGN KEY (service_id) REFERENCES services(id)`
- `UNIQUE (code)`
- `INDEX (booking_date)`
- `UNIQUE (shop_id, booking_date, queue_number)`

## detail_bookings
| Kolom | Tipe | NULL | Default eksplisit | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK; AUTO_INCREMENT |
| `booking_id` | BIGINT UNSIGNED | Tidak | — | FK → bookings.id; ON DELETE CASCADE |
| `service_id` | BIGINT UNSIGNED | Ya | — | FK → services.id; ON DELETE SET NULL |
| `service_name` | VARCHAR(255) | Tidak | — | Snapshot nama |
| `price` | INT UNSIGNED | Tidak | — | Snapshot harga |
| `duration` | INT UNSIGNED | Tidak | — | Snapshot durasi menit |
| `quantity` | INT UNSIGNED | Tidak | 1 | — |
| `subtotal` | INT UNSIGNED | Tidak | — | price × quantity; dihitung aplikasi |
| `created_at` | TIMESTAMP | Ya | — | Waktu dibuat |
| `updated_at` | TIMESTAMP | Ya | — | Waktu diubah |

Constraint/index:

- `PRIMARY KEY (id)`
- `FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE`
- `FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL`

## payment_events
| Kolom | Tipe | NULL | Default eksplisit | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK; AUTO_INCREMENT |
| `booking_id` | BIGINT UNSIGNED | Tidak | — | FK → bookings.id |
| `status` | VARCHAR(255) | Tidak | — | Kode aktif referensi mencatat paid |
| `provider` | VARCHAR(255) | Tidak | — | Penyedia/mode pembayaran |
| `created_at` | TIMESTAMP | Ya | — | Waktu dibuat |
| `updated_at` | TIMESTAMP | Ya | — | Waktu diubah |

Constraint/index:

- `PRIMARY KEY (id)`
- `FOREIGN KEY (booking_id) REFERENCES bookings(id)`
- `UNIQUE (booking_id, status)`

## subscription_invoices
| Kolom | Tipe | NULL | Default eksplisit | Keterangan |
|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | Tidak | — | PK; AUTO_INCREMENT |
| `shop_id` | BIGINT UNSIGNED | Tidak | — | FK → shops.id |
| `code` | VARCHAR(255) | Tidak | — | UNIQUE; awalan SUB- di aplikasi |
| `amount` | INT UNSIGNED | Tidak | — | Nominal historis; backend menetapkan Rp99.000 |
| `status` | VARCHAR(255) | Tidak | 'pending' | — |
| `expires_at` | TIMESTAMP | Tidak | — | 30 menit ditetapkan aplikasi |
| `paid_at` | TIMESTAMP | Ya | — | — |
| `period_start` | TIMESTAMP | Ya | — | — |
| `period_end` | TIMESTAMP | Ya | — | — |
| `snap_token` | TEXT | Ya | — | — |
| `created_at` | TIMESTAMP | Ya | — | Waktu dibuat |
| `updated_at` | TIMESTAMP | Ya | — | Waktu diubah |

Constraint/index:

- `PRIMARY KEY (id)`
- `FOREIGN KEY (shop_id) REFERENCES shops(id)`
- `UNIQUE (code)`

## Ketentuan lintas tabel

- `services.shop_id`, `operational_schedules.shop_id`, dan `bookings.shop_id` wajib tanpa default gerai pada pembangunan ulang. Ini berbeda dari default ID gerai bawaan pada migration historis ZIP.
- FK tidak menjamin booking dan layanan berasal dari gerai sama.
- FK tidak menjamin booking mempunyai satu detail; proses pembuatan wajib transaksional.
- Soft delete layanan tidak mengosongkan FK. SET NULL pada detail berlaku pada hard delete yang diizinkan seluruh constraint. `bookings.service_id` tetap wajib dan dapat memblokir hard delete layanan.
- Kolom snapshot tetap menjelaskan transaksi setelah katalog berubah.
- `payment_events` bukan cicilan dan tidak menyimpan tagihan langganan.
