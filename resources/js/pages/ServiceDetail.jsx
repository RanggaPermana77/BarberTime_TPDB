import React from 'react';
import { Link } from '../components';
import { rupiah } from '../api';

export default function ServiceDetail({ id, services, }) {
    const service = services.find(
        (item) => String(item.id) === String(id)
    );

    if (!service) {
        return (
            <section className="page wrap">
                <h1>Layanan tidak tersedia.</h1>

                <p className="page-description">
                    Layanan mungkin sudah dihapus atau dinonaktifkan
                    oleh pengelola.
                </p>

                <Link className="button" href="/layanan">
                    Kembali ke katalog
                </Link>
            </section>
        );
    }

    const paymentAmount = service.price;

    return (
        <section className="page wrap">
            <Link className="underlined-link" href="/layanan">
                Kembali ke layanan
            </Link>

            <div className="detail-grid">
                <div>
                    <p className="overline">
                        {service.category}
                        {service.sample ? ' · Data contoh' : ''}
                    </p>

                    <h1>{service.name}</h1>

                    <p className="page-description">
                        {service.description}
                    </p>

                    <h2>Sebelum kunjungan</h2>

                    <p>
                        Pilih tanggal dan jam yang tersedia. Jadwal
                        ditahan selama 15 menit saat menunggu pembayaran.
                        Datang sesuai jam pada tiket antreanmu.
                    </p>

                    <p>
                        Layanan berlangsung di gerai yang kamu pilih.
                        Pengelola menentukan kapster saat kunjungan.
                    </p>
                </div>

                <aside className="form-surface service-total">
                    <h2>Ringkasan layanan</h2>

                    <dl className="detail-values">
                        <div>
                            <dt>Durasi</dt>
                            <dd>{service.duration} menit</dd>
                        </div>

                        <div>
                            <dt>
                                Harga
                                {service.sample ? ' contoh' : ''}
                            </dt>
                            <dd>{rupiah(service.price)}</dd>
                        </div>

                        <div>
                            <dt>Pembayaran 100%</dt>
                            <dd>{rupiah(paymentAmount)}</dd>
                        </div>

                        <div>
                            <dt>Sisa setelah pembayaran</dt>
                            <dd>
                                {rupiah(service.price - paymentAmount)}
                            </dd>
                        </div>
                    </dl>

                    <Link
                        className="button full"
                        href={`/booking?service=${service.id}`}
                    >
                        Pilih tanggal &amp; jam
                    </Link>

                    <p className="ticket-note">
                        Ketersediaan diperiksa kembali saat booking
                        disimpan.
                    </p>
                </aside>
            </div>
        </section>
    );
}