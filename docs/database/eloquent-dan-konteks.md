# Relasi Eloquent dan konteks gerai

| Model | Tabel | Metode relasi |
|---|---|---|
| Shop | shops | users → hasMany(User)<br>services → hasMany(Service)<br>operationalSchedules → hasMany(OperationalSchedule)<br>bookings → hasMany(Booking)<br>subscriptionInvoices → hasMany(SubscriptionInvoice) |
| User | users | shop → belongsTo(Shop), nullable<br>bookings → hasMany(Booking) |
| Service | services | shop → belongsTo(Shop)<br>bookings → hasMany(Booking)<br>bookingDetails → hasMany(DetailBooking) |
| OperationalSchedule | operational_schedules | shop → belongsTo(Shop) |
| Booking | bookings | shop → belongsTo(Shop)<br>user → belongsTo(User)<br>service → belongsTo(Service)->withTrashed()<br>details → hasMany(DetailBooking)<br>paymentEvents → hasMany(PaymentEvent) |
| DetailBooking | detail_bookings | booking → belongsTo(Booking)<br>service → belongsTo(Service)->withTrashed(), nullable |
| PaymentEvent | payment_events | booking → belongsTo(Booking) |
| SubscriptionInvoice | subscription_invoices | shop → belongsTo(Shop) |

## Casting dan perlindungan

- `Service`: SoftDeletes; harga/durasi integer; active/sample boolean.
- `OperationalSchedule`: weekday/capacity integer; is_open boolean. Jam tetap string.
- `Booking`: nominal integer; tanggal/jam terkait cast datetime; snap_token disembunyikan. booking_date tetap sesuai implementasi yang sudah ditulis.
- `DetailBooking`: price/duration/quantity/subtotal integer.
- `SubscriptionInvoice`: amount integer; batas/periode/pembayaran cast datetime; snap_token disembunyikan. Cast datetime tidak mengubah tipe TIMESTAMP di MySQL.
- `User`: password cast hashed; password/remember_token disembunyikan; role/shop_id tidak masuk fillable.
- Model operasional lain memakai guarded id seperti pola referensi. Controller kelak harus memakai payload tervalidasi; jangan meneruskan seluruh request secara bebas.

## Konteks gerai yang diimplementasikan

- ShopContext didaftarkan dengan binding scoped.
- BelongsToShop terpasang pada Service, OperationalSchedule, dan Booking.
- Tanpa konteks, scope menambahkan `1 = 0`; pembuatan data ditolak.
- Dengan konteks, query dibatasi shop_id dan pembuatan data mengisi shop_id. shop_id berbeda pada pembuatan ditolak.
- ResolveShop memakai header X-BarberTime-Shop, kemudian gerai akun, kemudian slug barbertime.
- Callback booking mencari konteks lewat kode booking. Validasi signature/nominal belum diimplementasikan pada tahap database.
- Konteks dipulihkan/dibersihkan setelah pemakaian.

## Batas scope

User, Shop, DetailBooking, PaymentEvent, dan SubscriptionInvoice tidak diberi global scope tenant dalam implementasi ini. Akses detail/event harus melalui booking terotorisasi; akses invoice harus melalui gerai owner. Model ini sendiri bukan bukti bahwa otorisasi HTTP sudah selesai.

Scope bukan validasi seluruh perubahan: pemeriksaan update, perpindahan shop_id, cross-tenant foreign key, role, dan kepemilikan akan diterapkan pada endpoint terkait. Query builder langsung dan pelepasan global scope dapat melewati pembatasan model; penggunaannya harus terkontrol.
