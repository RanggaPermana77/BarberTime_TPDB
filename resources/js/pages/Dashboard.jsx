import React, { useEffect, useState } from 'react';

import { api, rupiah } from '../api';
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
    }).format(date) + ' WIB';
}

function formatDate(value) {
    if (!value) {
        return '-';
    }

    const date = new Date(`${value}T00:00:00+07:00`);

    if (Number.isNaN(date.getTime())) {
        return '-';
    }

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'long',
        timeZone: 'Asia/Jakarta',
    }).format(date);
}

function bookingStatusLabel(status) {
    const labels = {
        pending: 'Menunggu pembayaran',
        confirmed: 'Terkonfirmasi',
        completed: 'Selesai',
        cancelled: 'Dibatalkan',
        expired: 'Kedaluwarsa',
        payment_review: 'Perlu peninjauan',
    };

    return labels[status] || status || '-';
}

function paymentStatusLabel(status) {
    const labels = {
        unpaid: 'Belum lunas',
        pending: 'Menunggu verifikasi',
        paid: 'Lunas',
        cancelled: 'Dibatalkan',
        expired: 'Kedaluwarsa',
        review: 'Perlu peninjauan',
        failed: 'Gagal',
        denied: 'Ditolak',
    };

    return labels[status] || status || '-';
}

function StatusBadge({ status }) {
    let tone = 'neutral';

    if (['confirmed', 'completed'].includes(status)) {
        tone = 'success';
    } else if (
        ['cancelled', 'expired', 'payment_review'].includes(status)
    ) {
        tone = 'warning';
    }

    return (
        <span className={`dg-badge dg-badge-${tone}`}>
            {bookingStatusLabel(status)}
        </span>
    );
}

function DataTable({
    rows,
    columns,
    emptyMessage,
    label,
}) {
    if (rows.length === 0) {
        return (
            <p className="dg-empty">
                {emptyMessage}
            </p>
        );
    }

    return (
        <>
            <p className="dg-scroll-hint">
                Geser tabel untuk melihat kolom lainnya.
            </p>

            <div
                className="dg-table-wrap"
                role="region"
                aria-label={label}
                tabIndex={0}
            >
                <table className="dg-table">
                    <thead>
                        <tr>
                            {columns.map((column) => (
                                <th
                                    key={column.key}
                                    scope="col"
                                >
                                    {column.label}
                                </th>
                            ))}
                        </tr>
                    </thead>

                    <tbody>
                        {rows.map((row) => (
                            <tr key={row.id}>
                                {columns.map((column) => (
                                    <td key={column.key}>
                                        {column.render
                                            ? column.render(row)
                                            : row[column.key] ?? '-'}
                                    </td>
                                ))}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </>
    );
}

const bookingColumns = [
    {
        key: 'code',
        label: 'Kode booking',
        render: (row) => (
            <strong className="dg-code">
                {row.code}
            </strong>
        ),
    },
    {
        key: 'customer_name',
        label: 'Pelanggan',
    },
    {
        key: 'service_name',
        label: 'Layanan',
    },
    {
        key: 'starts_at',
        label: 'Jadwal kunjungan',
        render: (row) => formatWib(row.starts_at),
    },
    {
        key: 'display_status',
        label: 'Status booking',
        render: (row) => (
            <StatusBadge
                status={row.display_status || row.status}
            />
        ),
    },
    {
        key: 'payment_status',
        label: 'Pembayaran',
        render: (row) => paymentStatusLabel(
            row.payment_status
        ),
    },
    {
        key: 'queue_number',
        label: 'Antrean',
        render: (row) => row.queue_number ?? 'Belum terbit',
    },
    {
        key: 'total',
        label: 'Total',
        render: (row) => rupiah(row.total),
    },
];

const queueColumns = [
    {
        key: 'queue_number',
        label: 'Nomor',
        render: (row) => (
            <strong className="dg-queue-number">
                {row.queue_number}
            </strong>
        ),
    },
    {
        key: 'starts_at',
        label: 'Mulai',
        render: (row) => formatWib(row.starts_at),
    },
    {
        key: 'ends_at',
        label: 'Selesai',
        render: (row) => formatWib(row.ends_at),
    },
    {
        key: 'customer_name',
        label: 'Pelanggan',
    },
    {
        key: 'service_name',
        label: 'Layanan',
    },
    {
        key: 'code',
        label: 'Kode booking',
        render: (row) => (
            <span className="dg-code">
                {row.code}
            </span>
        ),
    },
];

const paymentColumns = [
    {
        key: 'code',
        label: 'Kode booking',
        render: (row) => (
            <strong className="dg-code">
                {row.code}
            </strong>
        ),
    },
    {
        key: 'paid_at',
        label: 'Waktu verifikasi',
        render: (row) => formatWib(row.paid_at),
    },
    {
        key: 'customer_name',
        label: 'Pelanggan',
    },
    {
        key: 'starts_at',
        label: 'Jadwal kunjungan',
        render: (row) => formatWib(row.starts_at),
    },
    {
        key: 'payment_amount',
        label: 'Nominal',
        render: (row) => rupiah(row.payment_amount),
    },
];

export default function Dashboard({ user }) {
    const [dashboard, setDashboard] = useState(null);

    const [date, setDate] = useState('');
    const [appliedDate, setAppliedDate] = useState('');
    const [reload, setReload] = useState(0);

    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [errorStatus, setErrorStatus] = useState(null);

    useEffect(() => {
        if (user?.role !== 'admin') {
            return undefined;
        }

        let cancelled = false;

        async function loadDashboard() {
            setLoading(true);
            setError('');
            setErrorStatus(null);

            try {
                const query = appliedDate
                    ? `?${new URLSearchParams({
                        date: appliedDate,
                    })}`
                    : '';

                const response = await api(
                    `/owner/dashboard${query}`
                );

                const summaryKeys = [
                    'bookings_total',
                    'bookings_pending',
                    'bookings_confirmed',
                    'bookings_completed',
                    'bookings_cancelled',
                    'bookings_expired',
                    'bookings_review',
                    'queue_total',
                    'payments_count',
                    'payments_amount',
                ];

                const summaryValid = summaryKeys.every(
                    (key) =>
                        Number.isFinite(
                            response.summary?.[key]
                        ) &&
                        response.summary[key] >= 0
                );

                if (
                    !response.shop?.id ||
                    typeof response.period?.date !== 'string' ||
                    !summaryValid ||
                    !Array.isArray(response.latest_bookings) ||
                    !Array.isArray(response.queue) ||
                    !Array.isArray(response.latest_payments)
                ) {
                    throw new Error(
                        'Informasi dashboard belum lengkap.'
                    );
                }

                if (!cancelled) {
                    setDashboard(response);
                    setDate(response.period.date);
                }
            } catch (requestError) {
                if (!cancelled) {
                    setDashboard(null);
                    setErrorStatus(
                        requestError.status || null
                    );

                    setError(
                        requestError.message ||
                            'Dashboard belum berhasil dimuat.'
                    );
                }
            } finally {
                if (!cancelled) {
                    setLoading(false);
                }
            }
        }

        loadDashboard();

        return () => {
            cancelled = true;
        };
    }, [user?.id, user?.role, appliedDate, reload]);

    function applyDate(event) {
        event.preventDefault();

        if (loading || !date) {
            return;
        }

        setAppliedDate(date);
        setReload((value) => value + 1);
    }

    if (!user) {
        return (
            <section className="wrap page dg-page">
                <p className="dg-eyebrow">
                    Area pengelola gerai
                </p>

                <h1 className="dg-title">
                    Masuk untuk melihat dashboard.
                </h1>

                <p className="dg-intro">
                    Gunakan akun pengelola yang terhubung
                    dengan gerai.
                </p>

                <Link
                    className="dg-button"
                    href="/masuk?next=/admin"
                >
                    Masuk ke akun
                </Link>
            </section>
        );
    }

    if (user.role !== 'admin') {
        return (
            <section className="wrap page dg-page">
                <h1 className="dg-title">
                    Dashboard khusus pengelola gerai.
                </h1>

                <p className="dg-intro">
                    Akun pelanggan dapat membuat booking
                    dan melihat riwayat kunjungannya.
                </p>

                <Link
                    className="dg-button"
                    href="/riwayat"
                >
                    Buka booking saya
                </Link>
            </section>
        );
    }

    const summary = dashboard?.summary;

    return (
        <section className="wrap page dg-page">
            <header className="dg-header">
                <div>
                    <p className="dg-eyebrow">
                        Area pengelola gerai
                    </p>

                    <h1 className="dg-title">
                        Dashboard gerai.
                    </h1>

                    <p className="dg-intro">
                        Pantau booking, antrean terkonfirmasi,
                        dan pembayaran pelanggan pada gerai kamu.
                    </p>
                </div>

                <button
                    className="dg-button dg-secondary"
                    type="button"
                    disabled={loading}
                    onClick={() => {
                        setReload((value) => value + 1);
                    }}
                >
                    {loading ? 'Memuat...' : 'Muat ulang'}
                </button>
            </header>

            <nav
                className="dg-navigation"
                aria-label="Pengelolaan gerai"
            >
                <Link href="/admin/layanan">
                    Layanan gerai
                </Link>

                <Link href="/admin/jadwal">
                    Jadwal gerai
                </Link>

                <Link href="/langganan">
                    Langganan gerai
                </Link>
            </nav>

            {loading ? (
                <Busy />
            ) : error ? (
                <div className="dg-error" role="alert">
                    <h2>Dashboard belum tersedia.</h2>

                    <p>{error}</p>

                    <div className="dg-actions">
                        <button
                            className="dg-button dg-secondary"
                            type="button"
                            onClick={() => {
                                setReload((value) => value + 1);
                            }}
                        >
                            Coba kembali
                        </button>

                        {errorStatus === 403 && (
                            <Link href="/langganan">
                                Periksa langganan
                            </Link>
                        )}

                        {errorStatus === 401 && (
                            <Link href="/masuk?next=/admin">
                                Masuk kembali
                            </Link>
                        )}
                    </div>
                </div>
            ) : dashboard ? (
                <>
                    <div className="dg-shop">
                        <div>
                            <span className="dg-muted">
                                Gerai yang dikelola
                            </span>

                            <strong>
                                {dashboard.shop.name}
                            </strong>
                        </div>

                        <p>
                            Paket aktif sampai{' '}
                            {formatWib(
                                dashboard.shop.subscription_until
                            )}
                        </p>
                    </div>

                    <form
                        className="dg-filter"
                        onSubmit={applyDate}
                    >
                        <label className="dg-field">
                            <span>Tanggal ringkasan</span>

                            <input
                                type="date"
                                value={date}
                                disabled={loading}
                                required
                                onChange={(event) => {
                                    setDate(event.target.value);
                                }}
                            />
                        </label>

                        <button
                            className="dg-button"
                            type="submit"
                            disabled={loading || !date}
                        >
                            Tampilkan
                        </button>
                    </form>

                    <div className="dg-period">
                        <p>
                            Ringkasan{' '}
                            <strong>
                                {formatDate(
                                    dashboard.period.date
                                )}
                            </strong>
                        </p>

                        <span>
                            Seluruh waktu menggunakan WIB.
                        </span>
                    </div>

                    <div className="dg-summary">
                        <article className="dg-metric">
                            <p>Booking kunjungan</p>

                            <strong>
                                {summary.bookings_total}
                            </strong>

                            <span>
                                Berdasarkan tanggal kunjungan
                            </span>
                        </article>

                        <article className="dg-metric">
                            <p>Antrean terkonfirmasi</p>

                            <strong>
                                {summary.queue_total}
                            </strong>

                            <span>
                                Lunas dan nomor antrean sudah terbit
                            </span>
                        </article>

                        <article className="dg-metric">
                            <p>Menunggu pembayaran</p>

                            <strong>
                                {summary.bookings_pending}
                            </strong>

                            <span>
                                Masih dalam batas pembayaran
                            </span>
                        </article>

                        <article className="dg-metric">
                            <p>Pembayaran terverifikasi</p>

                            <strong className="dg-money">
                                {rupiah(summary.payments_amount)}
                            </strong>

                            <span>
                                {summary.payments_count} transaksi
                                berdasarkan waktu verifikasi
                            </span>
                        </article>
                    </div>

                    <section className="dg-panel">
                        <h2>Status booking kunjungan</h2>

                        <dl className="dg-breakdown">
                            <div>
                                <dt>Menunggu pembayaran</dt>
                                <dd>{summary.bookings_pending}</dd>
                            </div>

                            <div>
                                <dt>Terkonfirmasi</dt>
                                <dd>{summary.bookings_confirmed}</dd>
                            </div>

                            <div>
                                <dt>Selesai</dt>
                                <dd>{summary.bookings_completed}</dd>
                            </div>

                            <div>
                                <dt>Dibatalkan</dt>
                                <dd>{summary.bookings_cancelled}</dd>
                            </div>

                            <div>
                                <dt>Kedaluwarsa</dt>
                                <dd>{summary.bookings_expired}</dd>
                            </div>

                            <div>
                                <dt>Perlu peninjauan</dt>
                                <dd>{summary.bookings_review}</dd>
                            </div>
                        </dl>
                    </section>

                    <section className="dg-panel">
                        <div className="dg-panel-header">
                            <h2>Booking tanggal pilihan</h2>

                            <p>
                                Maksimal {dashboard.list_limit} booking
                                terbaru
                            </p>
                        </div>

                        <DataTable
                            rows={dashboard.latest_bookings}
                            columns={bookingColumns}
                            label="Daftar booking tanggal pilihan"
                            emptyMessage={
                                'Belum ada booking untuk tanggal kunjungan ini.'
                            }
                        />
                    </section>

                    <section className="dg-panel">
                        <div className="dg-panel-header">
                            <h2>Antrean terkonfirmasi</h2>

                            <p>
                                Maksimal {dashboard.list_limit} antrean,
                                diurutkan menurut jadwal kunjungan
                            </p>
                        </div>

                        <DataTable
                            rows={dashboard.queue}
                            columns={queueColumns}
                            label="Daftar antrean terkonfirmasi"
                            emptyMessage={
                                'Belum ada antrean terkonfirmasi untuk tanggal ini.'
                            }
                        />
                    </section>

                    <section className="dg-panel">
                        <div className="dg-panel-header">
                            <h2>Pembayaran terverifikasi</h2>

                            <p>
                                Maksimal {dashboard.list_limit} transaksi
                                terbaru
                            </p>
                        </div>

                        <p className="dg-help">
                            Berdasarkan tanggal pembayaran diverifikasi
                            dalam WIB, untuk booking berstatus
                            terkonfirmasi atau selesai.
                            Invoice paket gerai tidak termasuk.
                        </p>

                        <DataTable
                            rows={dashboard.latest_payments}
                            columns={paymentColumns}
                            label="Daftar pembayaran terverifikasi"
                            emptyMessage={
                                'Belum ada pembayaran yang memenuhi ketentuan pada tanggal ini.'
                            }
                        />
                    </section>

                    <p className="dg-updated">
                        Diperbarui {formatWib(
                            dashboard.server_time
                        )}. Klik Muat ulang untuk mengambil data terbaru.
                    </p>
                </>
            ) : null}
        </section>
    );
}