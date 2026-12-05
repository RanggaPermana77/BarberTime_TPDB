# Seeder Database

Tanggal: 06-12-2026

## Perubahan
- Membuat gerai bawaan BarberTime tanpa mengaktifkan langganan.
- Membuat empat layanan contoh sesuai ZIP.
- Membuat tujuh jadwal gerai bawaan.
- Membuat admin hanya pada lingkungan local/testing.
- Menghubungkan admin dan data operasional ke gerai secara eksplisit.
- Menjalankan seeder dalam transaksi dan memulihkan konteks gerai.
- Mengambil password admin baru dari konfigurasi lokal.

## Pelengkap terhadap referensi
- Password admin tidak ditulis dalam source code.
- Akun admin contoh memiliki shop_id.
- Pencarian data awal menyertakan shop_id.
- Seeder menolak akun contoh yang sudah memiliki role/gerai berbeda.
- Tidak menimpa password admin yang sudah ada.

## Pengujian
Isi hasil aktual:
- Seeder pertama.
- Pemeriksaan relasi data.
- Seeder ulang.
- Jumlah layanan dan jadwal setelah pengulangan.

## Berikutnya
Verifikasi constraint, snapshot, isolasi gerai, dan dokumentasi database.