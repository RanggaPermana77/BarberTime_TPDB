import React from 'react';
import { Link } from '../components';
import { rupiah } from '../api';

const dayNames = [
    'Senin',
    'Selasa',
    'Rabu',
    'Kamis',
    'Jumat',
    'Sabtu',
    'Minggu',
];

export default function Home({ services, meta }) {
    return (
        <>
            <section className="hero wrap">
                <div className="hero-copy">
                    <h1>
                        Potong rambut,
                        <br />
                        sesuai waktumu.
                    </h1>

                    <p className="hero-description">
                        Lihat layanan, pilih slot kunjungan, lalu simpan nomor
                        antreanmu. Booking langsung di gerai pilihanmu.
                    </p>

                    <div className="hero-actions">
                        <Link className="button" href="/booking">
                            Pilih jadwal kunjungan
                        </Link>

                        <Link className="underlined-link" href="/layanan">
                            Lihat layanan
                        </Link>
                    </div>

                    <div className="hero-note">
                        <span className="mini-clock" aria-hidden="true" />

                        <p>
                            Jadwal gerai, jelas sejak awal.
                            <br />
                            <span>
                                Tanpa memilih barber, cukup pilih waktumu.
                            </span>
                        </p>
                    </div>
                </div>

                <VisitPreview services={services} meta={meta} />
            </section>

            <section className="service-section wrap" id="layanan">
                <div className="section-intro">
                    <div>
                        <h2>Menu layanan</h2>
                    </div>

                    <p>
                        Dari potongan rutin sampai perawatan lengkap.
                        Harga dan durasi terlihat sebelum kamu booking.
                    </p>
                </div>

                <ServiceList services={services} />
            </section>

            <section className="hours-section">
                <div className="wrap hours-grid">
                    <div>
                        <p className="overline">Rencanakan kunjunganmu</p>

                        <h2>
                            Waktu yang pas.
                            <br />
                            Hasil yang rapi.
                        </h2>

                        <p>
                            Cek jam operasional, lalu pilih slot yang tersedia
                            di halaman booking. Jadwal menggunakan Waktu
                            Indonesia Barat.
                        </p>

                        <Link
                            className="button button-light"
                            href="/booking"
                        >
                            Pilih waktu kunjungan
                        </Link>
                    </div>

                    <div className="hours-list">
                        <h3>Jam operasional</h3>

                        {meta.schedules.map((day) => (
                            <div key={day.id}>
                                <span>{dayNames[day.weekday - 1]}</span>

                                <strong>
                                    {day.is_open
                                        ? `${day.opens_at} – ${day.closes_at}`
                                        : 'Tutup'}
                                </strong>
                            </div>
                        ))}

                        <p>WIB · Jadwal gerai pilihanmu</p>
                    </div>
                </div>
            </section>
        </>
    );
}

function VisitPreview({ services, meta }) {
    const service = services[0];

    return (
        <aside
            className="visit-preview"
            aria-label="Contoh tampilan tiket antrean"
        >
            <div className="preview-heading">
                <h2>Tiket kunjunganmu</h2>
                <span className="status confirmed">Contoh tiket</span>
            </div>

            <p className="ticket-note">
                Tiket dan nomor antrean diterbitkan setelah pembayaran penuh
                tervalidasi.
            </p>

            <div className="preview-number">
                <span>Nomor antrean contoh</span>
                <strong>A001</strong>
                <p>Datang sesuai jadwal yang kamu pilih.</p>
            </div>

            <div className="ticket-perforation" />

            <dl className="detail-values">
                <div>
                    <dt>Layanan</dt>
                    <dd>{service?.name || 'Pilih dari katalog'}</dd>
                </div>

                <div>
                    <dt>Durasi</dt>
                    <dd>
                        {service
                            ? `${service.duration} menit`
                            : 'Sesuai layanan'}
                    </dd>
                </div>

                {service && (
                    <div>
                        <dt>
                            Pembayaran {meta.payment_percentage}%
                            {service.sample ? ' (contoh)' : ''}
                        </dt>

                        <dd>
                            {rupiah(
                                Math.ceil(
                                    service.price
                                    * meta.payment_percentage
                                    / 100
                                )
                            )}
                        </dd>
                    </div>
                )}
            </dl>

            <p className="preview-note">
                Pilih layanan · tentukan waktu · bayar penuh
            </p>

            <Link className="button full" href="/booking">
                Buat booking saya
            </Link>
        </aside>
    );
}

export function ServiceList({ services }) {
    if (!services.length) {
        return (
            <div className="empty-state">
                <h3>Menu layanan belum tersedia.</h3>

                <p>
                    Pengelola sedang menyiapkan daftar layanan.
                    Silakan cek kembali nanti.
                </p>
            </div>
        );
    }

    return (
        <>
            {services.some((service) => service.sample) && (
                <p className="sample-note">
                    Katalog pengembangan: layanan berlabel contoh dapat
                    diubah melalui halaman pengelola.
                </p>
            )}

            <div className="service-list">
                {services.map((service, index) => (
                    <article className="service-row" key={service.id}>
                        <span
                            className="service-number"
                            aria-hidden="true"
                        >
                            {String(index + 1).padStart(2, '0')}
                        </span>

                        <div className="service-description">
                            <span className="category">
                                {service.category}
                                {service.sample ? ' · Contoh' : ''}
                            </span>

                            <h3>
                                <Link
                                    className="service-title-link"
                                    href={`/layanan/${service.id}`}
                                >
                                    {service.name}
                                </Link>
                            </h3>

                            <p>{service.description}</p>
                        </div>

                        <span className="duration">
                            {service.duration} menit
                        </span>

                        <strong className="price">
                            {rupiah(service.price)}
                        </strong>

                        <Link
                            className="button button-outline"
                            href={`/layanan/${service.id}`}
                        >
                            Detail layanan
                        </Link>
                    </article>
                ))}
            </div>
        </>
    );
}