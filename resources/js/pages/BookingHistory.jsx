import React, { useEffect, useState } from 'react';

import { api, rupiah } from '../api';
import {
    bookingStatusLabel,
    paymentStatusLabel,
    bookingStatusTone,
} from '../booking-status';
import { Busy, Link } from '../components';

function formatWib(value) {
    if (!value) {
        return '-';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '-';
    }

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(date);
}

function displayStatus(booking, serverNow) {
    const pending =
        booking.status === 'pending' &&
        ['unpaid', 'pending'].includes(
            booking.payment_status
        );

    const deadline = Date.parse(booking.expires_at);

    if (
        pending &&
        (
            booking.expired ||
            (
                Number.isFinite(deadline) &&
                deadline <= serverNow
            )
        )
    ) {
        return 'expired';
    }

    return booking.display_status || booking.status;
}

export default function BookingHistory({ user }) {
    const [bookings, setBookings] = useState([]);
    const [pagination, setPagination] = useState(null);

    const [page, setPage] = useState(1);
    const [reload, setReload] = useState(0);

    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    const [serverOffset, setServerOffset] = useState(0);
    const [clock, setClock] = useState(Date.now);

    useEffect(() => {
        if (user?.role !== 'customer') {
            return undefined;
        }

        let cancelled = false;

        async function loadHistory() {
            setLoading(true);
            setError('');

            try {
                const response = await api(
                    `/bookings?page=${page}`
                );

                const paging = response.pagination;
                const serverTime = Date.parse(
                    response.server_time
                );

                if (
                    !Array.isArray(response.bookings) ||
                    !paging ||
                    !Number.isInteger(paging.current_page) ||
                    !Number.isInteger(paging.last_page) ||
                    !Number.isInteger(paging.total) ||
                    paging.current_page < 1 ||
                    paging.last_page < 1 ||
                    paging.total < 0 ||
                    !Number.isFinite(serverTime)
                ) {
                    throw new Error(
                        'Informasi riwayat booking belum lengkap.'
                    );
                }

                if (!cancelled) {
                    setBookings(response.bookings);
                    setPagination(paging);
                    setServerOffset(
                        serverTime - Date.now()
                    );
                    setClock(Date.now());
                }
            } catch (requestError) {
                if (!cancelled) {
                    setBookings([]);
                    setPagination(null);

                    setError(
                        requestError.message ||
                            'Riwayat booking belum berhasil dimuat.'
                    );
                }
            } finally {
                if (!cancelled) {
                    setLoading(false);
                }
            }
        }

        loadHistory();

        return () => {
            cancelled = true;
        };
    }, [user?.id, user?.role, page, reload]);

    useEffect(() => {
        const hasPending = bookings.some(
            (booking) =>
                booking.status === 'pending' &&
                ['unpaid', 'pending'].includes(
                    booking.payment_status
                )
        );

        if (!hasPending) {
            return undefined;
        }

        const timer = window.setInterval(() => {
            setClock(Date.now());
        }, 1000);

        return () => window.clearInterval(timer);
    }, [bookings]);

    if (!user) {
        return (
            <section className="wrap page bh-page">
                <p className="bh-eyebrow">
                    Riwayat booking
                </p>

                <h1 className="bh-title">
                    Masuk untuk melihat booking kamu.
                </h1>

                <p className="bh-intro">
                    Gunakan akun pelanggan yang dipakai
                    saat membuat booking.
                </p>

                <Link
                    className="bh-button"
                    href="/masuk?next=/riwayat"
                >
                    Masuk ke akun
                </Link>
            </section>
        );
    }

    if (user.role !== 'customer') {
        return (
            <section className="wrap page bh-page">
                <h1 className="bh-title">
                    Riwayat khusus akun pelanggan.
                </h1>

                <p className="bh-intro">
                    Akun pengelola digunakan untuk mengatur
                    operasional gerai.
                </p>

                <Link
                    className="bh-button"
                    href="/admin"
                >
                    Buka pengelolaan gerai
                </Link>
            </section>
        );
    }

    return (
        <section className="wrap page bh-page">
            <header className="bh-header">
                <div>
                    <p className="bh-eyebrow">
                        Akun pelanggan
                    </p>

                    <h1 className="bh-title">
                        Booking saya.
                    </h1>

                    <p className="bh-intro">
                        Lihat booking di seluruh gerai,
                        periksa statusnya, dan buka informasi
                        kunjunganmu. Seluruh jadwal menggunakan WIB.
                    </p>
                </div>

                <button
                    className="bh-button bh-secondary"
                    type="button"
                    disabled={loading}
                    onClick={() => {
                        setReload((value) => value + 1);
                    }}
                >
                    {loading ? 'Memuat...' : 'Muat ulang'}
                </button>
            </header>

            {error && (
                <div className="bh-error" role="alert">
                    <p>{error}</p>

                    <button
                        className="bh-button bh-secondary"
                        type="button"
                        onClick={() => {
                            setReload((value) => value + 1);
                        }}
                    >
                        Coba kembali
                    </button>
                </div>
            )}

            {loading ? (
                <Busy />
            ) : error ? null : bookings.length === 0 ? (
                <div className="bh-empty">
                    <h2>Belum ada booking.</h2>

                    <p>
                        Setelah membuat booking, informasi
                        kunjunganmu akan muncul di sini.
                    </p>

                    <Link
                        className="bh-button"
                        href="/booking"
                    >
                        Buat booking
                    </Link>
                </div>
            ) : (
                <>
                    <p className="bh-count" role="status">
                        {pagination.total} booking tersimpan.
                        Menampilkan halaman{' '}
                        {pagination.current_page} dari{' '}
                        {pagination.last_page}.
                    </p>

                    <div className="bh-list">
                        {bookings.map((booking) => {
                            const status = displayStatus(
                                booking,
                                clock + serverOffset
                            );

                            return (
                                <article
                                    className="bh-card"
                                    key={booking.id}
                                >
                                    <div className="bh-card-header">
                                        <div>
                                            <p className="bh-eyebrow">
                                                {booking.shop?.name ||
                                                    'Gerai tidak tersedia'}
                                            </p>

                                            <h2 className="bh-service">
                                                {booking.service_name ||
                                                    'Layanan booking'}
                                            </h2>
                                        </div>

                                        <span
                                            className={
                                                'bh-status bh-status-' +
                                                bookingStatusTone(status)
                                            }
                                        >
                                            {bookingStatusLabel(status)}
                                        </span>
                                    </div>

                                    <p className="bh-code">
                                        Kode booking:{' '}
                                        <strong>
                                            {booking.code}
                                        </strong>
                                    </p>

                                    <dl className="bh-details">
                                        <div>
                                            <dt>Jadwal kunjungan</dt>

                                            <dd>
                                                {formatWib(
                                                    booking.starts_at
                                                )} WIB
                                            </dd>
                                        </div>

                                        <div>
                                            <dt>Selesai sesuai jadwal</dt>

                                            <dd>
                                                {formatWib(
                                                    booking.ends_at
                                                )} WIB
                                            </dd>
                                        </div>

                                        <div>
                                            <dt>Pembayaran</dt>

                                            <dd>
                                                {paymentStatusLabel(
                                                    booking.payment_status
                                                )}
                                            </dd>
                                        </div>

                                        <div>
                                            <dt>
                                                {status === 'cancelled'
                                                    ? 'Nomor antrean tercatat'
                                                    : 'Nomor antrean'}
                                            </dt>

                                            <dd>
                                                {booking.queue_number ??
                                                    'Belum diterbitkan'}
                                            </dd>
                                        </div>

                                        <div>
                                            <dt>Total tagihan</dt>

                                            <dd>
                                                {rupiah(booking.total)}
                                            </dd>
                                        </div>
                                    </dl>

                                    {status === 'payment_review' && (
                                        <p className="bh-note">
                                            Hubungi pengelola gerai
                                            dengan menyertakan kode
                                            booking untuk peninjauan.
                                        </p>
                                    )}

                                    {status === 'cancelled' && (
                                        <p className="bh-note">
                                            Booking dibatalkan.
                                            Nomor antrean yang tercatat
                                            tidak berlaku untuk
                                            pelayanan booking ini.
                                            {booking.payment_status === 'paid' && (
                                                <>
                                                    {' '}Hubungi
                                                    pengelola untuk
                                                    tindak lanjut
                                                    pembayaran.
                                                </>
                                            )}
                                        </p>
                                    )}

                                    <div className="bh-card-actions">
                                        {booking.detail_path ? (
                                            <Link
                                                className="bh-button bh-secondary"
                                                href={booking.detail_path}
                                            >
                                                Lihat detail booking
                                            </Link>
                                        ) : (
                                            <span className="bh-note">
                                                Detail gerai belum
                                                tersedia.
                                            </span>
                                        )}
                                    </div>
                                </article>
                            );
                        })}
                    </div>

                    <nav
                        className="bh-pagination"
                        aria-label="Halaman riwayat booking"
                    >
                        <button
                            className="bh-button bh-secondary"
                            type="button"
                            disabled={
                                loading ||
                                pagination.current_page <= 1
                            }
                            onClick={() => {
                                setPage(
                                    pagination.current_page - 1
                                );
                            }}
                        >
                            Sebelumnya
                        </button>

                        <span>
                            {pagination.current_page}
                            {' / '}
                            {pagination.last_page}
                        </span>

                        <button
                            className="bh-button bh-secondary"
                            type="button"
                            disabled={
                                loading ||
                                pagination.current_page >=
                                    pagination.last_page
                            }
                            onClick={() => {
                                setPage(
                                    pagination.current_page + 1
                                );
                            }}
                        >
                            Berikutnya
                        </button>
                    </nav>
                </>
            )}
        </section>
    );
}