<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#faf7f1">
    <meta name="description" content="Pilih layanan dan jadwal kunjungan barbershop Anda. Booking dan antrean dalam satu tempat bersama BarberTime.">
    <title>BarberTime | Waktu untuk tampil rapi</title>

    @viteReactRefresh
    @vite('resources/js/main.jsx')
</head>
<body>
    <div id="root"></div>
    <noscript>Aktifkan JavaScript untuk memilih jadwal dan melakukan booking BarberTime.</noscript>
</body>
</html>