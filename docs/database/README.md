# Dokumentasi Database BarberTime TPDB

## Lingkup

Fondasi database pembangunan ulang berdasarkan UTS bagian 5 dan kode aktif ZIP: delapan tabel inti, 88 kolom, sepuluh relasi bisnis, model Eloquent, konteks gerai, dan data awal. Dokumen mencatat kode yang ditulis dalam sesi dan hasil pengujian yang dilaporkan pengguna; bukan audit otomatis seluruh repository/server.

## Daftar dokumen

1. [Data dictionary delapan tabel](data-dictionary.md).
2. [Relasi dan notasi Chen](relasi-dan-erd.md).
3. [ERD keseluruhan](erd-chen.svg).
4. [ERD rinci gerai dan katalog](erd-chen-gerai.svg).
5. [ERD rinci booking dan pembayaran](erd-chen-booking.svg).
6. [ERD rinci langganan](erd-chen-langganan.svg).
7. [Pemetaan UTS, ZIP, dan migration](pemetaan-uts-migration.md).
8. [Relasi Eloquent dan konteks gerai](eloquent-dan-konteks.md).
9. [Verifikasi dan batas penyelesaian](verifikasi-dan-batas.md).
10. [SQL pembacaan struktur/integritas](pemeriksaan-schema.sql).

Source Graphviz setiap diagram disertakan dengan ekstensi .dot. Diagram SVG bisa dibuka langsung di browser. Semua gambar memakai kotak, belah ketupat, dan elips yang sesuai notasi Chen. Atribut PK digarisbawahi; tipe/nullable/default tercantum pada data dictionary.

## Lingkungan yang dilaporkan

Windows, PowerShell, Laragon; PHP CLI 8.2.30; MySQL 5.7.39; database barbertime_tpdb. Dependensi backend mengacu composer.lock referensi. Setelah koreksi audit frontend, pengguna melaporkan Vite 6.4.6 dan follow-redirects 1.16.3 dengan npm audit tanpa temuan pada waktu pemeriksaan.

## Keputusan penting

- Schema baru memakai payment_amount langsung, tanpa deposit.
- shop_id operasional wajib tanpa default; konteks dan seeder mengisinya eksplisit.
- users.shop_id nullable dan tidak unik; owner tetap role admin.
- Layanan soft delete; snapshot transaksi dipertahankan.
- payment_events terpisah dari subscription_invoices.
- Tanpa konteks, scope tidak membuka seluruh data.
- Langganan gerai bawaan tidak otomatis diaktifkan.

## Tahap berikutnya

Autentikasi, endpoint API, booking transaksional/locking, pembayaran, langganan, email, dashboard, dan perbandingan UI. Schema dan scope belum membuktikan fitur-fitur tersebut selesai. Tidak ada perubahan kode aplikasi yang disertakan dalam paket dokumentasi ini.
