import React, { useEffect, useState } from 'react';
import { api, rupiah } from '../api';
import { Busy, Link, Notice } from '../components';

const features = [
    'Link booking khusus gerai',
    'Pengaturan layanan, jadwal, dan kuota online',
    'Pembayaran penuh saat pelanggan booking',
    'Pengelolaan booking dan antrean',
    'Riwayat dan laporan pembayaran',
];

const scheduleExamples = [
    {
        time: '10.00',
        service: 'Classic Haircut',
        information: 'Lunas · 30 menit',
    },
    {
        time: '10.30',
        service: 'Haircut & Wash',
        information: 'Lunas · 60 menit',
    },
    {
        time: '11.00',
        service: 'Beard Trim',
        information: 'Lunas · 30 menit',
    },
];

export default function Plans({ user }) {
    const [plan, setPlan] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    async function loadPlan() {
        setLoading(true);
        setError('');

        try {
            const data = await api('/subscriptions/plans');

            if (
                typeof data.price !== 'number' ||
                !Number.isFinite(data.price) ||
                data.price <= 0
            ) {
                throw new Error('Informasi harga paket belum tersedia.');
            }

            setPlan(data);
        } catch (requestError) {
            setError(
                requestError.message ||
                    'Informasi paket belum berhasil dimuat.'
            );
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => {
        loadPlan();
    }, []);

    if (loading) {
        return (
            <div className="wrap sb">
                <Busy />
            </div>
        );
    }

    if (error || !plan) {
        return (
            <div className="wrap sb">
                <Notice retry={loadPlan}>
                    {error || 'Informasi paket belum tersedia.'}
                </Notice>
            </div>
        );
    }

    const isOwner = user?.role === 'admin';

    const destination = isOwner
        ? '/langganan'
        : '/daftar-gerai';

    return (
        <div className="wrap sb">
            <div className="sb-audience">
                <p className="sb-eyebrow">
                    Untuk pemilik barbershop
                </p>

                <Link
                    className="sb-link"
                    href="/masuk?next=/langganan"
                >
                    Masuk pengelola
                </Link>
            </div>

            <section
                className="sb-hero"
                aria-labelledby="plans-heading"
            >
                <div>
                    <p className="sb-eyebrow">
                        Satu gerai. Satu tempat mengatur booking.
                    </p>

                    <h1 id="plans-heading">
                        Fokus melayani.
                        <br />
                        Jadwal biar
                        <br />
                        lebih tertata.
                    </h1>

                    <p className="sb-lead">
                        Beri pelanggan cara mudah memilih jam dan
                        membayar. Pantau booking, antrean, dan
                        pembayaran gerai dari satu dashboard.
                    </p>

                    <div className="sb-actions">
                        <Link
                            className="sb-button"
                            href={destination}
                        >
                            {isOwner
                                ? 'Buka langganan saya'
                                : 'Daftarkan barbershop'}
                        </Link>

                        <a
                            className="sb-link"
                            href="#paket-gerai"
                        >
                            Lihat paket
                        </a>
                    </div>

                    <p className="sb-note">
                        Langganan bulanan · Kuota online diatur
                        oleh gerai
                    </p>
                </div>

                <div className="sb-demo">
                    <h2>Gambaran jadwal gerai</h2>

                    <p className="sb-note">
                        Contoh tampilan · 2 kuota online
                    </p>

                    {scheduleExamples.map((example) => (
                        <div
                            className="sb-slot"
                            key={example.time}
                        >
                            <strong>{example.time}</strong>

                            <div>
                                <strong>
                                    {example.service}
                                </strong>

                                <small>
                                    {example.information}
                                </small>
                            </div>

                            <div className="sb-open">
                                <strong>
                                    Masih tersedia
                                </strong>

                                <small>1 kuota online</small>
                            </div>
                        </div>
                    ))}

                    <p className="sb-note">
                        Ilustrasi jadwal, bukan data booking
                        gerai.
                    </p>
                </div>
            </section>

            <section
                className="sb-benefits"
                aria-label="Manfaat paket gerai"
            >
                <div>
                    <h3>Kuota sesuai kesiapan gerai</h3>

                    <p>
                        Tentukan kapasitas booking online sesuai
                        tenaga dan waktu pelayanan.
                    </p>
                </div>

                <div>
                    <h3>Booking jelas, pembayaran tercatat</h3>

                    <p>
                        Pantau pelanggan yang sudah membayar
                        melalui status pembayaran pada sistem.
                    </p>
                </div>

                <div>
                    <h3>Satu link untuk pelanggan</h3>

                    <p>
                        Bagikan halaman booking gerai lewat
                        WhatsApp atau bio Instagram.
                    </p>
                </div>
            </section>

            <section
                className="sb-pricing"
                id="paket-gerai"
                aria-labelledby="package-heading"
            >
                <div>
                    <p className="sb-eyebrow">
                        Paket BarberTime
                    </p>

                    <h2 id="package-heading">
                        Mulai dari satu gerai.
                        <br />
                        Kelola setiap kunjungan.
                    </h2>

                    <p>
                        Fitur utama booking dan pengelolaan
                        termasuk dalam satu paket bulanan.
                    </p>

                    <div className="sb-callout">
                        <strong>
                            Halaman booking milik gerai
                        </strong>

                        <p className="sb-url">
                            /b/nama-geraimu
                        </p>
                    </div>

                    <p className="sb-note">
                        Jadwal, layanan, booking, dan laporan
                        ditampilkan sesuai konteks gerai.
                    </p>
                </div>

                <div className="sb-panel">
                    <h3>Paket Gerai</h3>

                    <p className="sb-price">
                        {rupiah(plan.price)}
                        <small> / bulan</small>
                    </p>

                    <p>Untuk 1 gerai barbershop</p>

                    <ul className="sb-features">
                        {features.map((feature) => (
                            <li key={feature}>
                                <span aria-hidden="true">
                                    ✓
                                </span>

                                <span>{feature}</span>
                            </li>
                        ))}
                    </ul>

                    <Link
                        className="sb-button sb-full"
                        href={destination}
                    >
                        {isOwner
                            ? 'Buka langganan saya'
                            : 'Pilih paket & daftarkan gerai'}
                    </Link>

                    <p className="sb-note">
                        Perpanjangan dilakukan oleh pemilik
                        gerai. Tidak ada debit otomatis.
                    </p>
                </div>
            </section>

            <section
                className="sb-faq"
                aria-labelledby="package-faq"
            >
                <h2 id="package-faq">
                    Sesuai cara kerja barbershopmu.
                </h2>

                <div className="sb-two">
                    <div>
                        <h3>
                            Jumlah kapster berbeda-beda?
                        </h3>

                        <p>
                            Pemilik menentukan kuota online per
                            jadwal. Kapster yang melayani
                            ditentukan pengelola saat kunjungan.
                        </p>
                    </div>

                    <div>
                        <h3>
                            Sudah punya pelanggan walk-in?
                        </h3>

                        <p>
                            Sisihkan kapasitas untuk pelanggan
                            langsung. Buka kuota online sesuai
                            kapasitas yang siap dipesan.
                        </p>
                    </div>
                </div>
            </section>
        </div>
    );
}