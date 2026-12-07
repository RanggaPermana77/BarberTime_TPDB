# Pemetaan UTS, ZIP, dan pembangunan ulang

Dokumen ini berdasarkan rancangan UTS bagian 5, kode aktif ZIP yang dianalisis, dan kode pembangunan ulang yang diberikan selama sesi. Pemeriksaan langsung struktur server dilakukan dengan SQL pendamping; dokumen bukan hasil introspeksi otomatis komputer pengguna.

## Pemetaan migration

Awalan waktu migration baru dibuat oleh Artisan pada saat pengerjaan. Sufiks berikut digunakan untuk menghindari menebak nama timestamp yang tidak ditampilkan.

| Objek UTS | Migration pembangunan ulang | Referensi historis ZIP |
|---|---|---|
| users: kolom dasar | 0001_01_01_000000_create_users_table.php | Migration users bawaan |
| shops; users.shop_id/phone/role | *_create_shops_and_extend_users.php | create_barbertime_tables menambah phone/role; add_shop_subscriptions membuat shops dan shop_id |
| services | *_create_services_table.php | create_barbertime_tables; add_shop_subscriptions |
| operational_schedules | *_create_operational_schedules_table.php | create_barbertime_tables; add_shop_subscriptions |
| bookings | *_create_bookings_table.php | create_barbertime_tables; require_full_booking_payment; add_shop_subscriptions |
| detail_bookings | *_create_detail_bookings_table.php | create_detail_bookings_table |
| payment_events | *_create_payment_events_table.php | create_barbertime_tables |
| subscription_invoices | *_create_subscription_invoices_table.php | add_shop_subscriptions |

## Keputusan implementasi

| Pokok | UTS / kode referensi | Pembangunan ulang dan dampak |
|---|---|---|
| Schema akhir pembayaran | ZIP pernah memakai deposit, kemudian diubah ke payment_amount | Langsung payment_amount; tidak menciptakan sejarah migrasi palsu |
| shop_id operasional | ZIP memberi default ID gerai bawaan untuk data lama | Wajib tanpa default pada services, operational_schedules, bookings; setiap penulisan harus menentukan konteks/gerai |
| Data historis | ZIP memindahkan data ke gerai bawaan dan melakukan backfill detail | Tidak melakukan backfill karena database baru; data awal dibuat lewat seeder |
| Kategori layanan | UTS menyatakan default tanpa nilai rinci | Potong rambut, pelengkap dari migration ZIP |
| FK detail | ZIP cascade booking_id dan set null service_id | Dipertahankan |
| users.shop_id | Nullable, tidak unik | Dipertahankan; owner role admin, bukan role owner baru |
| Kolom kompatibilitas | bookings.service_id dan service_name masih ada | Dipertahankan walau sudah memiliki detail_bookings |
| Tipe jam dan status | VARCHAR | Dipertahankan; tidak diubah menjadi TIME/ENUM |
| Flag langganan lama | Migration akhir ZIP menghapus legacy jika ada | Tidak membuat kolom legacy atau bypass langganan |
| Payment events | Penjelasan konseptual UTS memberi contoh beberapa status | Kode aktif hanya mencatat paid; tidak mengklaim semua status gateway sudah dicatat |
| Relasi model | Sebagian belum didefinisikan di ZIP | Metode relasi dilengkapi; PaymentEvent menjadi model tambahan untuk tabel yang sama |
| Tanpa konteks gerai | Scope ZIP tidak memfilter saat konteks kosong | Query diberi 1 = 0; pembuatan data tanpa konteks/gerai tidak sesuai ditolak |
| Resolusi gerai bawaan | ZIP mengasumsikan ID 1 | Dicari lewat slug barbertime; tidak bergantung nomor ID |
| Admin contoh | Seeder ZIP tidak mengisi shop_id eksplisit | Admin lokal dihubungkan ke gerai bawaan |
| Password admin contoh | Password contoh tertulis di seeder ZIP | Diambil dari konfigurasi lokal; tidak disimpan pada source; tidak mereset akun yang sudah ada |
| Pencarian data seeder | ZIP mencari layanan berdasarkan nama dan jadwal berdasarkan hari | Menyertakan shop_id agar gerai tidak bercampur |

## Data awal

Gerai bawaan: BarberTime, slug barbertime, alamat Gerai BarberTime, subscription_until NULL. Jadwal tujuh hari 09:00–18:00, capacity 1, is_open true. Seeder tidak membayar invoice atau mengaktifkan langganan.

| Layanan | Harga rupiah | Durasi menit | Kategori | sample |
|---|---:|---:|---|---|
| Classic Haircut | 45000 | 30 | Potong rambut | true |
| Haircut & Wash | 65000 | 60 | Potong rambut | true |
| Beard Trim | 30000 | 30 | Perawatan | true |
| Complete Grooming | 90000 | 60 | Paket | true |

Admin contoh hanya local/testing: admin@barbertime.test, role admin, shop_id gerai bawaan. Nomor contoh 000 dipertahankan dari referensi. Password tidak dicantumkan dalam dokumentasi. Seeder tidak otomatis menambahkan akun QA yang hanya disebut dokumen lama.

Gerai hasil pendaftaran owner kelak dimulai dengan katalog kosong dan tujuh jadwal tertutup. Ini perilaku aplikasi yang belum dibuat pada tahap database, berbeda dari data contoh gerai bawaan.

## Tabel pendukung

migrations, password_reset_tokens, sessions, cache, cache_locks, jobs, job_batches, dan failed_jobs adalah tabel pendukung Laravel; tidak dihitung sebagai delapan tabel bisnis dan tidak dimasukkan ke ERD Chen bisnis. Session/cache masih dapat memakai driver file selama pengembangan awal.

## Aturan bisnis untuk tahap berikutnya

Belum dianggap selesai hanya karena schema/model tersedia:

- Asia/Jakarta; interval slot dan kelipatan durasi 30 menit; batas booking 30 hari.
- Pembuatan booking dan minimal satu detail dalam transaksi, locking jadwal, pemeriksaan kapasitas sepanjang durasi, serta hold 15 menit.
- Harga dihitung backend; payment_amount booking baru sama dengan total; subtotal sama dengan price × quantity.
- Kepemilikan pengguna, otorisasi admin, validasi gerai layanan/booking, dan pembatasan update.
- Pembayaran penuh tervalidasi, signature/nominal webhook, idempotensi, transisi status, pembatalan, pembayaran terlambat, dan email.
- Invoice 30 menit, reuse pending, aktivasi idempotent, penambahan bulan dengan addMonthNoOverflow dari max(sekarang, akhir langganan), tanpa debit otomatis.
- Middleware sudah ditulis, tetapi pemasangan pada API dan uji HTTP dilakukan bersama endpoint terkait.

Ekspor CSV tidak ditemukan pada kode aktif ZIP. Keputusan menambah ekspor minimal belum diselesaikan dan berada di luar target database malam ini.

## Revisi penerbitan nomor antrean

Mengikuti ketentuan UTS TPDB:
- BT-005 membuat kode booking dan menahan slot selama 15 menit.
- BT-005 belum menerbitkan nomor antrean.
- BT-006 menerbitkan nomor antrean setelah pembayaran penuh
  tervalidasi backend.

Kolom bookings.queue_number diubah menjadi nullable melalui
migration baru. Unique gabungan shop_id, booking_date, dan
queue_number tetap dipertahankan.

Keputusan ini menggantikan ketentuan lama kolom wajib serta
perilaku ZIP yang memberi nomor ketika booking sementara dibuat.
ZIP digunakan sebagai acuan UI.
