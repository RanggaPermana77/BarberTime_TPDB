-- Pemeriksaan database BarberTime.
-- Tidak menambah, mengubah, atau menghapus data bisnis.

USE `barbertime_tpdb`;

-- 1. Database yang diperiksa dan versi server.
SELECT
    DATABASE() AS database_aktif,
    VERSION() AS versi_server;


-- 2. Delapan tabel inti.
SELECT
    TABLE_NAME,
    ENGINE,
    TABLE_COLLATION
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'barbertime_tpdb'
  AND TABLE_NAME IN (
      'shops',
      'users',
      'services',
      'operational_schedules',
      'bookings',
      'detail_bookings',
      'payment_events',
      'subscription_invoices'
  )
ORDER BY TABLE_NAME;


-- 3. Struktur kolom: tipe, nullable, default, dan auto increment.
SELECT
    TABLE_NAME,
    ORDINAL_POSITION,
    COLUMN_NAME,
    COLUMN_TYPE,
    IS_NULLABLE,
    COLUMN_DEFAULT,
    EXTRA
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'barbertime_tpdb'
  AND TABLE_NAME IN (
      'shops',
      'users',
      'services',
      'operational_schedules',
      'bookings',
      'detail_bookings',
      'payment_events',
      'subscription_invoices'
  )
ORDER BY TABLE_NAME, ORDINAL_POSITION;


-- 4. Primary key, unique index, dan index lainnya.
-- NON_UNIQUE = 0 berarti index unik, termasuk primary key.
SELECT
    TABLE_NAME,
    INDEX_NAME,
    NON_UNIQUE,
    SEQ_IN_INDEX,
    COLUMN_NAME
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = 'barbertime_tpdb'
  AND TABLE_NAME IN (
      'shops',
      'users',
      'services',
      'operational_schedules',
      'bookings',
      'detail_bookings',
      'payment_events',
      'subscription_invoices'
  )
ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX;


-- 5. Foreign key dan aksi referensial.
SELECT
    k.TABLE_NAME,
    k.CONSTRAINT_NAME,
    k.COLUMN_NAME,
    k.REFERENCED_TABLE_NAME,
    k.REFERENCED_COLUMN_NAME,
    r.UPDATE_RULE,
    r.DELETE_RULE
FROM information_schema.KEY_COLUMN_USAGE AS k
INNER JOIN information_schema.REFERENTIAL_CONSTRAINTS AS r
    ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA
   AND r.TABLE_NAME = k.TABLE_NAME
   AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
WHERE k.TABLE_SCHEMA = 'barbertime_tpdb'
  AND k.REFERENCED_TABLE_NAME IS NOT NULL
  AND k.TABLE_NAME IN (
      'shops',
      'users',
      'services',
      'operational_schedules',
      'bookings',
      'detail_bookings',
      'payment_events',
      'subscription_invoices'
  )
ORDER BY
    k.TABLE_NAME,
    k.CONSTRAINT_NAME,
    k.ORDINAL_POSITION;


-- PEMERIKSAAN INTEGRITAS
-- Query 6–11 diharapkan menghasilkan nol baris.

-- 6. Booking dengan gerai berbeda dari gerai layanan.
SELECT
    b.id AS booking_id,
    b.shop_id AS gerai_booking,
    s.shop_id AS gerai_layanan
FROM `barbertime_tpdb`.`bookings` AS b
INNER JOIN `barbertime_tpdb`.`services` AS s
    ON s.id = b.service_id
WHERE b.shop_id <> s.shop_id;


-- 7. Booking tanpa rincian layanan.
SELECT
    b.id AS booking_tanpa_detail
FROM `barbertime_tpdb`.`bookings` AS b
WHERE NOT EXISTS (
    SELECT 1
    FROM `barbertime_tpdb`.`detail_bookings` AS d
    WHERE d.booking_id = b.id
);


-- 8. Subtotal yang tidak sesuai harga × jumlah.
SELECT
    id,
    booking_id,
    price,
    quantity,
    subtotal
FROM `barbertime_tpdb`.`detail_bookings`
WHERE subtotal <> price * quantity;


-- 9. Nomor hari di luar 1–7.
SELECT
    id,
    shop_id,
    weekday
FROM `barbertime_tpdb`.`operational_schedules`
WHERE weekday NOT BETWEEN 1 AND 7;


-- 10. Gerai dengan lebih dari tujuh jadwal.
SELECT
    shop_id,
    COUNT(*) AS jumlah_jadwal
FROM `barbertime_tpdb`.`operational_schedules`
GROUP BY shop_id
HAVING COUNT(*) > 7;


-- 11. Durasi layanan kurang dari 30 atau bukan kelipatan 30 menit.
SELECT
    id,
    shop_id,
    duration
FROM `barbertime_tpdb`.`services`
WHERE duration < 30
   OR MOD(duration, 30) <> 0;


-- PEMERIKSAAN SISA DATA UJI
-- Ketiga jumlah berikut diharapkan bernilai 0.

-- 12. Gerai pengujian.
SELECT
    COUNT(*) AS gerai_uji_tersisa
FROM `barbertime_tpdb`.`shops`
WHERE slug LIKE 'verify-a-%'
   OR slug LIKE 'verify-b-%';


-- 13. Booking pengujian.
SELECT
    COUNT(*) AS booking_uji_tersisa
FROM `barbertime_tpdb`.`bookings`
WHERE code LIKE 'BT-VERIFY-%';


-- 14. Invoice pengujian.
SELECT
    COUNT(*) AS invoice_uji_tersisa
FROM `barbertime_tpdb`.`subscription_invoices`
WHERE code LIKE 'SUB-VERIFY-%';