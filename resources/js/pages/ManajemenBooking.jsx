import React, { useEffect, useRef, useState } from 'react';

import { api, rupiah } from '../api';
import {
    bookingStatusLabel,
    paymentStatusLabel,
    bookingStatusTone,
} from '../booking-status';
import { Busy, Link } from '../components';

const statuses = [
    'pending',
    'confirmed',
    'in_progress',
    'completed',
    'cancelled',
    'expired',
    'payment_review',
];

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
    }).format(date) + ' WIB';
}

function Badge({ booking }) {
    const status = booking.display_status || booking.status;

    return (
        <span
            className={
                'mbk-badge mbk-badge-' +
                bookingStatusTone(status)
            }
        >
            {bookingStatusLabel(status)}
        </span>
    );
}

function Info({ label, children }) {
    return (
        <div>
            <dt>{label}</dt>
            <dd>{children}</dd>
        </div>
    );
}

export default function ManajemenBooking({
    user,
    bookingId = null,
}) {
    const query = new URLSearchParams(
        window.location.search
    );

    const initialDate = query.get('date') || '';

    const [date, setDate] = useState(initialDate);
    const [status, setStatus] = useState('all');

    const [filters, setFilters] = useState({
        date: initialDate,
        status: 'all',
    });

    const [page, setPage] = useState(1);
    const [reload, setReload] = useState(0);

    const [data, setData] = useState(null);
    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState('');

    const [error, setError] = useState('');
    const [errorStatus, setErrorStatus] = useState(null);
    const [message, setMessage] = useState('');

    const actionBusy = useRef(false);
    const feedbackRef = useRef(null);

    useEffect(() => {
        if (user?.role !== 'admin') {
            return undefined;
        }

        let cancelled = false;

        async function load() {
            setLoading(true);
            setError('');
            setErrorStatus(null);
            setMessage('');

            try {
                let path;

                if (bookingId) {
                    path = `/owner/bookings/${bookingId}`;
                } else {
                    const params = new URLSearchParams({
                        status: filters.status,
                        page: String(page),
                    });

                    if (filters.date) {
                        params.set('date', filters.date);
                    }

                    path = `/owner/bookings?${params}`;
                }

                const response = await api(path);

                if (!response.shop?.id) {
                    throw new Error(
                        'Informasi gerai belum lengkap.'
                    );
                }

                if (bookingId) {
                    if (
                        String(response.booking?.id) !==
                            String(bookingId) ||
                        !Array.isArray(
                            response.booking?.details
                        ) ||
                        !Array.isArray(
                            response.booking?.status_actions
                        ) ||
                        !response.payment_summary
                    ) {
                        throw new Error(
                            'Detail booking belum lengkap.'
                        );
                    }
                } else if (
                    !Array.isArray(response.bookings) ||
                    !response.pagination ||
                    !response.filters?.date
                ) {
                    throw new Error(
                        'Daftar booking belum lengkap.'
                    );
                }

                if (!cancelled) {
                    setData(response);

                    if (!bookingId) {
                        setDate(response.filters.date);
                        setStatus(response.filters.status);
                    }
                }
            } catch (requestError) {
                if (!cancelled) {
                    setData(null);
                    setErrorStatus(
                        requestError.status || null
                    );

                    setError(
                        requestError.message ||
                            'Data booking belum berhasil dimuat.'
                    );
                }
            } finally {
                if (!cancelled) {
                    setLoading(false);
                }
            }
        }

        load();

        return () => {
            cancelled = true;
        };
    }, [
        user?.id,
        user?.role,
        bookingId,
        filters.date,
        filters.status,
        page,
        reload,
    ]);

    function applyFilters(event) {
        event.preventDefault();

        if (loading || saving || !date) {
            return;
        }

        setPage(1);
        setFilters({ date, status });
        setReload((value) => value + 1);
    }

    async function changeStatus(action) {
        if (
            !data?.booking ||
            loading ||
            actionBusy.current
        ) {
            return;
        }

        let confirmation =
            `${action.label} untuk booking ${data.booking.code}?`;

        if (action.status === 'completed') {
            confirmation +=
                '\nStatus selesai tidak dapat dikembalikan melalui halaman ini.';
        }

        if (
            action.status === 'cancelled' &&
            data.booking.payment_status === 'paid'
        ) {
            confirmation +=
                '\nPembayaran tetap tercatat lunas. ' +
                'Pembatalan tidak otomatis mengembalikan dana.';
        }

        if (!window.confirm(confirmation)) {
            return;
        }

        actionBusy.current = true;
        setSaving(action.status);
        setError('');
        setErrorStatus(null);
        setMessage('');

        try {
            const response = await api(
                `/owner/bookings/${bookingId}/status`,
                {
                    method: 'PATCH',
                    body: {
                        status: action.status,
                        expected_status: data.booking.status,
                    },
                }
            );

            if (
                String(response.booking?.id) !==
                    String(bookingId) ||
                !Array.isArray(
                    response.booking?.status_actions
                ) ||
                !Array.isArray(response.booking?.details) ||
                !response.payment_summary
            ) {
                throw new Error(
                    'Respons perubahan belum lengkap. Muat ulang detail booking.'
                );
            }

            setData(response);
            setMessage(
                response.message ||
                    'Status booking berhasil diperbarui.'
            );
        } catch (requestError) {
            setError(
                requestError.message ||
                    'Status booking belum berhasil diperbarui.'
            );

            setErrorStatus(
                requestError.status || null
            );

            if (requestError.status === 409) {
                try {
                    const refreshed = await api(
                        `/owner/bookings/${bookingId}`
                    );

                    if (
                        String(refreshed.booking?.id) ===
                            String(bookingId) &&
                        Array.isArray(
                            refreshed.booking?.status_actions
                        ) &&
                        Array.isArray(
                            refreshed.booking?.details
                        ) &&
                        refreshed.payment_summary
                    ) {
                        setData(refreshed);
                    }
                } catch (refreshError) {
                    setError(
                        `${requestError.message} ` +
                        `Detail terbaru belum berhasil dimuat: ` +
                        refreshError.message
                    );
                }
            }
        } finally {
            actionBusy.current = false;
            setSaving('');

            feedbackRef.current?.scrollIntoView({
                behavior: 'smooth',
                block: 'start',
            });
        }
    }

    if (!user) {
        return (
            <section className="wrap page mbk-page">
                <h1 className="mbk-title">
                    Masuk untuk mengelola booking.
                </h1>

                <p className="mbk-intro">
                    Gunakan akun pengelola gerai.
                </p>

                <Link
                    className="mbk-button"
                    href="/masuk?next=/admin/booking"
                >
                    Masuk ke akun
                </Link>
            </section>
        );
    }

    if (user.role !== 'admin') {
        return (
            <section className="wrap page mbk-page">
                <h1 className="mbk-title">
                    Halaman khusus pengelola gerai.
                </h1>

                <p className="mbk-intro">
                    Gunakan Booking saya untuk melihat
                    kunjungan milik akun pelanggan.
                </p>

                <Link
                    className="mbk-button"
                    href="/riwayat"
                >
                    Buka booking saya
                </Link>
            </section>
        );
    }

    const booking = data?.booking;
    const payment = data?.payment_summary;
    const pagination = data?.pagination;

    const backPath = booking
        ? '/admin/booking?date=' +
            encodeURIComponent(booking.booking_date)
        : '/admin/booking';

    return (
        <section className="wrap page mbk-page">
            <header
                className="mbk-header"
                ref={feedbackRef}
            >
                <div>
                    <p className="mbk-eyebrow">
                        Area pengelola gerai
                    </p>

                    <h1 className="mbk-title">
                        {bookingId
                            ? 'Detail booking.'
                            : 'Booking dan antrean.'}
                    </h1>

                    <p className="mbk-intro">
                        {bookingId
                            ? 'Periksa pelanggan, pembayaran, dan status pelayanan.'
                            : 'Pantau kunjungan pelanggan dan kelola status pelayanan gerai.'}
                    </p>
                </div>

                <button
                    className="mbk-button mbk-secondary"
                    type="button"
                    disabled={loading || Boolean(saving)}
                    onClick={() => {
                        setReload((value) => value + 1);
                    }}
                >
                    {loading ? 'Memuat...' : 'Muat ulang'}
                </button>
            </header>

            <nav
                className="mbk-navigation"
                aria-label="Pengelolaan gerai"
            >
                <Link href="/admin">Dashboard</Link>
                <Link href="/admin/layanan">Layanan gerai</Link>
                <Link href="/admin/jadwal">Jadwal gerai</Link>
                <Link href="/langganan">Langganan gerai</Link>
            </nav>

            {error && (
                <div className="mbk-error" role="alert">
                    <p>{error}</p>

                    {errorStatus === 403 && (
                        <Link href="/langganan">
                            Periksa langganan
                        </Link>
                    )}

                    {errorStatus === 401 && (
                        <Link href="/masuk?next=/admin/booking">
                            Masuk kembali
                        </Link>
                    )}
                </div>
            )}

            {message && (
                <div className="mbk-success" role="status">
                    {message}
                </div>
            )}

            {loading ? (
                <Busy />
            ) : !data ? (
                <div className="mbk-panel">
                    <p>Data booking belum tersedia.</p>

                    <button
                        className="mbk-button mbk-secondary"
                        type="button"
                        onClick={() => {
                            setReload((value) => value + 1);
                        }}
                    >
                        Coba kembali
                    </button>
                </div>
            ) : (
                <>
                    <p className="mbk-shop">
                        Gerai yang dikelola:{' '}
                        <strong>{data.shop.name}</strong>
                    </p>

                    {bookingId && booking ? (
                        <>
                            <p>
                                <Link href={backPath}>
                                    Kembali ke daftar booking
                                </Link>
                            </p>

                            <section className="mbk-panel">
                                <div className="mbk-card-header">
                                    <div>
                                        <p className="mbk-eyebrow">
                                            Kode booking
                                        </p>

                                        <h2 className="mbk-code">
                                            {booking.code}
                                        </h2>
                                    </div>

                                    <Badge booking={booking} />
                                </div>

                                {booking.requires_review && (
                                    <div className="mbk-warning">
                                        Booking memerlukan peninjauan.
                                        Periksa rincian nominal dan
                                        catatan pembayaran sebelum
                                        menentukan tindak lanjut.
                                        Booking bermasalah tidak dapat
                                        langsung diproses sebagai
                                        pelayanan.
                                    </div>
                                )}

                                {booking.status === 'cancelled' &&
                                    booking.payment_status === 'paid' && (
                                        <div className="mbk-warning">
                                            Booking dibatalkan,
                                            tetapi pembayaran tetap
                                            tercatat lunas.
                                            Pengembalian dana tidak
                                            dilakukan otomatis.
                                        </div>
                                    )}

                                <dl className="mbk-details">
                                    <Info label="Pelanggan">
                                        {booking.customer?.name ||
                                            booking.customer_name}
                                    </Info>

                                    <Info label="Email">
                                        {booking.customer?.email || '-'}
                                    </Info>

                                    <Info label="Telepon">
                                        {booking.customer?.phone || '-'}
                                    </Info>

                                    <Info label="Layanan">
                                        {booking.service_name}
                                    </Info>

                                    <Info label="Mulai kunjungan">
                                        {formatWib(booking.starts_at)}
                                    </Info>

                                    <Info label="Selesai sesuai jadwal">
                                        {formatWib(booking.ends_at)}
                                    </Info>

                                    <Info label="Status pelayanan">
                                        {bookingStatusLabel(
                                            booking.display_status ||
                                                booking.status
                                        )}
                                    </Info>

                                    <Info label="Pembayaran">
                                        {paymentStatusLabel(
                                            booking.payment_status
                                        )}
                                    </Info>

                                    <Info label="Nomor antrean tercatat">
                                        {booking.queue_number ??
                                            'Belum diterbitkan'}
                                    </Info>

                                    <Info label="Waktu verifikasi pembayaran">
                                        {formatWib(booking.paid_at)}
                                    </Info>

                                    <Info label="Batas pembayaran">
                                        {formatWib(booking.expires_at)}
                                    </Info>

                                    <Info label="Total tagihan">
                                        {rupiah(booking.total)}
                                    </Info>

                                    <Info label="Nominal pembayaran tercatat">
                                        {rupiah(booking.payment_amount)}
                                    </Info>

                                    <Info label="Kesesuaian nominal lokal">
                                        {payment.amount_matches
                                            ? 'Sesuai rincian booking'
                                            : 'Tidak sesuai; perlu diperiksa'}
                                    </Info>
                                </dl>
                            </section>

                            <section className="mbk-panel">
                                <h2>Rincian layanan</h2>

                                {booking.details.map((detail) => (
                                    <div
                                        className="mbk-service-row"
                                        key={detail.id}
                                    >
                                        <div>
                                            <strong>
                                                {detail.service_name}
                                            </strong>

                                            <p className="mbk-help">
                                                {detail.duration} menit
                                                {' - '}
                                                Jumlah {detail.quantity}
                                            </p>
                                        </div>

                                        <strong>
                                            {rupiah(detail.subtotal)}
                                        </strong>
                                    </div>
                                ))}
                            </section>

                            <section className="mbk-panel">
                                <h2>Perbarui status pelayanan</h2>

                                <p className="mbk-help">
                                    Perubahan pelayanan mempertahankan
                                    nomor antrean dan catatan pembayaran.
                                    Muat ulang untuk memperbarui
                                    tindakan yang tersedia.
                                </p>

                                {booking.status_actions.length === 0 ? (
                                    <p>
                                        Tidak ada perubahan status
                                        yang tersedia untuk kondisi
                                        booking ini.
                                    </p>
                                ) : (
                                    <div className="mbk-actions">
                                        {booking.status_actions.map(
                                            (action) => (
                                                <button
                                                    key={action.status}
                                                    className={
                                                        action.status ===
                                                            'cancelled'
                                                            ? 'mbk-button mbk-danger'
                                                            : 'mbk-button'
                                                    }
                                                    type="button"
                                                    disabled={Boolean(saving)}
                                                    onClick={() => {
                                                        changeStatus(action);
                                                    }}
                                                >
                                                    {saving === action.status
                                                        ? 'Menyimpan...'
                                                        : action.label}
                                                </button>
                                            )
                                        )}
                                    </div>
                                )}
                            </section>

                            <section className="mbk-panel">
                                <h2>Catatan pembayaran</h2>

                                {booking.payment_events.length === 0 ? (
                                    <p className="mbk-help">
                                        Belum ada catatan pembayaran.
                                    </p>
                                ) : (
                                    <div className="mbk-table-wrap">
                                        <table className="mbk-table">
                                            <thead>
                                                <tr>
                                                    <th scope="col">Waktu</th>
                                                    <th scope="col">Status</th>
                                                    <th scope="col">Penyedia</th>
                                                </tr>
                                            </thead>

                                            <tbody>
                                                {booking.payment_events.map(
                                                    (event) => (
                                                        <tr key={event.id}>
                                                            <td>
                                                                {formatWib(
                                                                    event.created_at
                                                                )}
                                                            </td>
                                                            <td>
                                                                {event.status}
                                                            </td>
                                                            <td>
                                                                {event.provider}
                                                            </td>
                                                        </tr>
                                                    )
                                                )}
                                            </tbody>
                                        </table>
                                    </div>
                                )}

                                <p className="mbk-help">
                                    Maksimal 20 catatan terbaru.
                                    Kesesuaian nominal lokal tidak
                                    menggantikan verifikasi pembayaran.
                                </p>
                            </section>
                        </>
                    ) : (
                        <>
                            <form
                                className="mbk-filter"
                                onSubmit={applyFilters}
                            >
                                <label className="mbk-field">
                                    <span>Tanggal kunjungan</span>

                                    <input
                                        type="date"
                                        value={date}
                                        required
                                        onChange={(event) => {
                                            setDate(event.target.value);
                                        }}
                                    />
                                </label>

                                <label className="mbk-field">
                                    <span>Status booking/pelayanan</span>

                                    <select
                                        value={status}
                                        onChange={(event) => {
                                            setStatus(event.target.value);
                                        }}
                                    >
                                        <option value="all">
                                            Semua status
                                        </option>

                                        {statuses.map((value) => (
                                            <option
                                                key={value}
                                                value={value}
                                            >
                                                {bookingStatusLabel(value)}
                                            </option>
                                        ))}
                                    </select>
                                </label>

                                <button
                                    className="mbk-button"
                                    type="submit"
                                >
                                    Tampilkan
                                </button>
                            </form>

                            <p className="mbk-help" role="status">
                                {pagination.total} booking.
                                Halaman {pagination.current_page}
                                {' dari '}
                                {pagination.last_page}.
                                Jadwal menggunakan WIB.
                            </p>

                            {data.bookings.length === 0 ? (
                                <div className="mbk-panel">
                                    <h2>Belum ada booking.</h2>

                                    <p>
                                        Tidak ada booking yang sesuai
                                        dengan tanggal dan status pilihan.
                                    </p>
                                </div>
                            ) : (
                                <div className="mbk-list">
                                    {data.bookings.map((item) => (
                                        <article
                                            className="mbk-panel"
                                            key={item.id}
                                        >
                                            <div className="mbk-card-header">
                                                <h2>{item.customer_name}</h2>
                                                <Badge booking={item} />
                                            </div>

                                            <p className="mbk-code">
                                                {item.code}
                                            </p>

                                            <dl className="mbk-details">
                                                <Info label="Layanan">
                                                    {item.service_name}
                                                </Info>

                                                <Info label="Mulai">
                                                    {formatWib(item.starts_at)}
                                                </Info>

                                                <Info label="Pembayaran">
                                                    {paymentStatusLabel(
                                                        item.payment_status
                                                    )}
                                                </Info>

                                                <Info label="Antrean">
                                                    {item.queue_number ??
                                                        'Belum terbit'}
                                                </Info>

                                                <Info label="Total">
                                                    {rupiah(item.total)}
                                                </Info>
                                            </dl>

                                            {item.requires_review && (
                                                <p className="mbk-help">
                                                    Perlu pemeriksaan
                                                    informasi pembayaran.
                                                </p>
                                            )}

                                            <div className="mbk-actions">
                                                <Link
                                                    className="mbk-button mbk-secondary"
                                                    href={
                                                        `/admin/booking/${item.id}`
                                                    }
                                                >
                                                    Lihat detail
                                                </Link>
                                            </div>
                                        </article>
                                    ))}
                                </div>
                            )}

                            <nav
                                className="mbk-pagination"
                                aria-label="Halaman booking pengelola"
                            >
                                <button
                                    className="mbk-button mbk-secondary"
                                    type="button"
                                    disabled={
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
                                    className="mbk-button mbk-secondary"
                                    type="button"
                                    disabled={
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
                </>
            )}
        </section>
    );
}