# Model dan Relasi Eloquent

Tanggal: 06-12-2026

## Perubahan
- Menambahkan model untuk delapan tabel inti.
- Melengkapi hubungan hasMany dan belongsTo sesuai FK.
- Mengaktifkan soft delete pada Service.
- Mempertahankan akses layanan yang di-soft-delete melalui
  relasi historis dengan withTrashed.
- Menambahkan cast angka, boolean, tanggal, dan hash password.
- Menyembunyikan password, remember_token, serta snap_token.
- Menjaga role dan shop_id di luar fillable User.

## Pelengkap terhadap kode referensi
- Melengkapi metode relasi yang belum didefinisikan dalam ZIP.
- Menambahkan model PaymentEvent untuk tabel yang sudah ada.
- Tidak menambahkan tabel atau fitur bisnis.

## Pengujian
Isi hasil aktual pemeriksaan syntax dan query Tinker.
Jika belum ada data, pengujian relasi dengan data nyata
ditunda sampai seeder tersedia.

## Pekerjaan berikutnya
- ShopContext dan pembatasan query berdasarkan gerai.
- Seeder gerai bawaan, layanan contoh, jadwal, dan admin lokal.
- Verifikasi hubungan menggunakan data.