<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Konfirmasi Booking BarberTime</title>
</head>
<body style="margin: 0; padding: 24px 12px; background: #f7f6ed; color: #214638; font-family: Arial, sans-serif;">
    <table
        role="presentation"
        width="100%"
        cellspacing="0"
        cellpadding="0"
        style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #d9ddd3;"
    >
        <tr>
            <td style="padding: 28px 24px; border-bottom: 1px solid #d9ddd3;">
                <h1 style="margin: 0 0 8px; font-size: 28px;">
                    BarberTime
                </h1>

                <p style="margin: 0; color: #687568;">
                    Konfirmasi booking layanan
                </p>
            </td>
        </tr>

        <tr>
            <td style="padding: 24px;">
                <p style="margin-top: 0;">
                    Halo, {{ $confirmation['customer_name'] }}.
                </p>

                <p style="line-height: 1.6;">
                    Pembayaran penuh booking kamu telah berhasil
                    diverifikasi. Berikut informasi booking di
                    <strong>{{ $confirmation['shop_name'] }}</strong>.
                </p>

                <div style="padding: 20px; margin: 24px 0; background: #edf2e5; text-align: center;">
                    <p style="margin: 0 0 8px;">
                        Nomor antrean
                    </p>

                    <p style="margin: 0; font-size: 36px; font-weight: bold;">
                        {{ $confirmation['queue_number'] }}
                    </p>
                </div>

                <h2 style="font-size: 20px;">
                    Informasi kunjungan
                </h2>

                <table
                    role="presentation"
                    width="100%"
                    cellspacing="0"
                    cellpadding="0"
                    style="font-size: 14px; line-height: 1.6;"
                >
                    <tr>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e4e6df;">
                            Kode booking
                        </td>
                        <td style="padding: 10px 0 10px 12px; border-bottom: 1px solid #e4e6df; text-align: right; overflow-wrap: anywhere;">
                            <strong>{{ $confirmation['code'] }}</strong>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e4e6df;">
                            Gerai
                        </td>
                        <td style="padding: 10px 0 10px 12px; border-bottom: 1px solid #e4e6df; text-align: right;">
                            {{ $confirmation['shop_name'] }}
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e4e6df;">
                            Alamat
                        </td>
                        <td style="padding: 10px 0 10px 12px; border-bottom: 1px solid #e4e6df; text-align: right;">
                            {{ $confirmation['shop_address'] }}
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e4e6df;">
                            Mulai
                        </td>
                        <td style="padding: 10px 0 10px 12px; border-bottom: 1px solid #e4e6df; text-align: right;">
                            {{ $confirmation['starts_at'] }} WIB
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e4e6df;">
                            Selesai sesuai jadwal
                        </td>
                        <td style="padding: 10px 0 10px 12px; border-bottom: 1px solid #e4e6df; text-align: right;">
                            {{ $confirmation['ends_at'] }} WIB
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e4e6df;">
                            Status pelayanan
                        </td>
                        <td style="padding: 10px 0 10px 12px; border-bottom: 1px solid #e4e6df; text-align: right;">
                            {{ $confirmation['booking_status_label'] ?? 'Menunggu pelayanan' }}
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e4e6df;">
                            Pembayaran
                        </td>
                        <td style="padding: 10px 0 10px 12px; border-bottom: 1px solid #e4e6df; text-align: right;">
                            <strong>Lunas</strong>
                        </td>
                    </tr>
                </table>

                <h2 style="margin-top: 28px; font-size: 20px;">
                    Rincian layanan
                </h2>

                @foreach ($confirmation['details'] as $detail)
                    <div style="padding: 12px 0; border-bottom: 1px solid #e4e6df;">
                        <p style="margin: 0 0 6px;">
                            <strong>{{ $detail['service_name'] }}</strong>
                        </p>

                        <p style="margin: 0; font-size: 14px; color: #687568;">
                            {{ $detail['duration'] }} menit
                            — Jumlah {{ $detail['quantity'] }}
                        </p>

                        <p style="margin: 8px 0 0;">
                            Rp {{ number_format($detail['subtotal'], 0, ',', '.') }}
                        </p>
                    </div>
                @endforeach

                <p style="margin: 24px 0; font-size: 18px;">
                    Total pembayaran:
                    <strong>
                        Rp {{ number_format($confirmation['total'], 0, ',', '.') }}
                    </strong>
                </p>

                @if (($confirmation['booking_status'] ?? 'confirmed') === 'completed')
                    <p style="line-height: 1.6;">
                        Pelayanan booking ini telah selesai.
                        Terima kasih telah menggunakan BarberTime.
                    </p>
                @elseif (($confirmation['booking_status'] ?? 'confirmed') === 'in_progress')
                    <p style="line-height: 1.6;">
                        Booking ini sedang dalam pelayanan.
                        Informasi status terbaru dapat dilihat
                        melalui website.
                    </p>
                @else
                    <p style="line-height: 1.6;">
                        Silakan datang sesuai jadwal dan tunjukkan
                        kode booking atau nomor antrean kepada
                        petugas gerai.
                    </p>
                @endif

                <p style="margin: 28px 0;">
                    <a
                        href="{{ $confirmation['booking_url'] }}"
                        style="display: inline-block; padding: 12px 18px; background: #214638; color: #ffffff; text-decoration: none;"
                    >
                        Lihat informasi booking
                    </a>
                </p>

                <p style="font-size: 13px; line-height: 1.6; color: #687568;">
                    Status pada email mengikuti waktu pengiriman.
                    Gunakan akun pelanggan pembuat booking untuk
                    melihat informasi terbaru di website.
                </p>
            </td>
        </tr>

        <tr>
            <td style="padding: 20px 24px; background: #f1f3ec; font-size: 12px; line-height: 1.6; color: #687568;">
                Email ini dibuat otomatis oleh BarberTime.
                Selama pengembangan, pengiriman diuji melalui
                Mailtrap Email Sandbox.
            </td>
        </tr>
    </table>
</body>
</html>