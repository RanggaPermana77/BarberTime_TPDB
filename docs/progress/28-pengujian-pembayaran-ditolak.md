# 28. Pengujian Pembayaran Ditolak

Tanggal: 2026-12-09

## Fitur terkait
BT-016 – Aktivasi dan Perpanjangan Paket Gerai.

## Tujuan
Memastikan pembayaran yang ditolak tidak mengaktifkan
atau menambahkan masa berlaku paket gerai.

## Langkah pengujian
- Mencatat masa berlaku gerai sebelum pengujian.
- Membuka pembayaran paket melalui halaman langganan.
- Menggunakan kartu pengujian Midtrans Sandbox
  untuk skenario pembayaran ditolak oleh bank.
- Menyelesaikan proses sampai muncul
  Payment declined by bank.
- Kembali ke halaman langganan.
- Memeriksa pembayaran pada invoice yang sama.
- Memeriksa hasil setelah refresh.

## Hasil pengujian
Hasil berikut dikonfirmasi sesuai oleh pengguna:
- Midtrans menampilkan penolakan pembayaran.
- Setelah pemeriksaan, invoice berstatus Gagal.
- Waktu verifikasi lunas tetap kosong.
- Periode paket belum ditetapkan.
- Masa berlaku gerai tidak bertambah atau berkurang.
- Paket yang sebelumnya aktif tetap mengikuti
  masa berlaku yang sudah dimiliki.
- Invoice lunas sebelumnya tidak berubah.

## Kesimpulan
Pembayaran yang ditolak tidak memberikan tambahan
masa aktif paket.

## Cakupan alur yang telah diuji
- Aktivasi setelah pembayaran berhasil.
- Perpanjangan dari akhir masa aktif sebelumnya.
- Pemeriksaan ulang tanpa penambahan masa aktif ganda.
- Invoice kedaluwarsa tanpa penambahan masa aktif.
- Pembayaran ditolak tanpa penambahan masa aktif.
- Penolakan akses invoice antar-gerai.
- Pembatasan akses untuk tamu dan akun pelanggan.
- Penggunaan halaman pada desktop dan layar kecil.

## Batas implementasi
Verifikasi pembayaran dilakukan melalui tombol
Periksa pembayaran yang menghubungi backend Midtrans.

Ngrok dan webhook otomatis tidak digunakan
dalam alur pengembangan lokal yang dipilih.

Skenario cancel, failure teknis, refund, dan reversal
tidak dinyatakan telah diuji oleh catatan ini.

## Bukti
- Pemberitahuan Payment declined by bank.
- Invoice berstatus Gagal.
- Masa berlaku gerai sebelum dan sesudah pengujian.