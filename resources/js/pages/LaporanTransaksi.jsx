import React, { useEffect, useState } from 'react';

import { api, rupiah } from '../api';
import {
    bookingStatusLabel,
    paymentStatusLabel,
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
        dateStyle: 'medium',
        timeZone: 'Asia/Jakarta',
    }).format(date);
}

function categoryLabel(value) {
    return {
        recognized: 'Rekap utama',
        cancelled: 'Booking dibatalkan',
        review: 'Perlu peninjauan',
    }[value] || value || '-';
}

function ReportTable({
    rows,
    columns,
    label,
    emptyMessage,
}) {
    if (rows.length === 0) {
        return (
            <p className="lt-empty">
                {emptyMessage}
            </p>
        );
    }

    return (
        <>
            <p className="lt-scroll-hint">
                Geser tabel untuk melihat kolom lainnya.
            </p>

            <div
                className="lt-table-wrap"
                role="region"
                aria-label={label}
                tabIndex={0}
            >
                <table className="lt-table">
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

const transactionColumns = [
    {
        key: 'code',
        label: 'Kode booking',
        render: (row) => (
            <strong className="lt-code">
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
        key: 'paid_at',
        label: 'Waktu verifikasi',
        render: (row) => formatWib(row.paid_at),
    },
    {
        key: 'starts_at',
        label: 'Jadwal kunjungan',
        render: (row) => formatWib(row.starts_at),
    },
    {
        key: 'status',
        label: 'Status pelayanan',
        render: (row) => bookingStatusLabel(row.status),
    },
    {
        key: 'payment_status',
        label: 'Status pembayaran',
        render: (row) => paymentStatusLabel(
            row.payment_status
        ),
    },
    {
        key: 'category',
        label: 'Kategori rekap',
        render: (row) => categoryLabel(row.category),
    },
    {
        key: 'payment_amount',
        label: 'Nominal',
        render: (row) => rupiah(row.payment_amount),
    },
    {
        key: 'detail_path',
        label: 'Tindakan',
        render: (row) => (
            <Link href={row.detail_path}>
                Lihat detail
            </Link>
        ),
    },
];

export default function LaporanTransaksi({ user }) {
    const [draft, setDraft] = useState({
        type: 'daily',
        date: '',
        month: '',
    });

    const [filters, setFilters] = useState({
        type: 'daily',
        date: '',
        month: '',
    });

    const [page, setPage] = useState(1);
    const [reload, setReload] = useState(0);

    const [report, setReport] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [errorStatus, setErrorStatus] = useState(null);

    useEffect(() => {
        if (user?.role !== 'admin') {
            return undefined;
        }

        let cancelled = false;

        async function loadReport() {
            setLoading(true);
            setError('');
            setErrorStatus(null);

            try {
                const query = new URLSearchParams({
                    type: filters.type,
                    page: String(page),
                });

                if (
                    filters.type === 'daily' &&
                    filters.date
                ) {
                    query.set('date', filters.date);
                }

                if (
                    filters.type === 'monthly' &&
                    filters.month
                ) {
                    query.set('month', filters.month);
                }

                const response = await api(
                    `/owner/reports/transactions?${query}`
                );

                const summaryKeys = [
                    'transactions_total',
                    'payments_count',
                    'payments_amount',
                    'cancelled_payments_count',
                    'cancelled_payments_amount',
                    'review_payments_count',
                    'review_payments_amount',
                ];

                const summaryValid = summaryKeys.every(
                    (key) =>
                        Number.isFinite(
                            response.summary?.[key]
                        ) &&
                        response.summary[key] >= 0
                );

                const paging = response.pagination;

                if (
                    !response.shop?.id ||
                    !response.period?.start_date ||
                    !response.period?.end_date ||
                    !summaryValid ||
                    !Array.isArray(response.daily) ||
                    !Array.isArray(response.transactions) ||
                    !paging ||
                    !Number.isInteger(paging.current_page) ||
                    !Number.isInteger(paging.last_page) ||
                    !Number.isInteger(paging.total) ||
                    paging.current_page < 1 ||
                    paging.last_page < 1 ||
                    paging.total < 0
                ) {
                    throw new Error(
                        'Informasi laporan belum lengkap.'
                    );
                }

                if (!cancelled) {
                    setReport(response);

                    setDraft((previous) => ({
                        type: response.period.type,

                        date: response.period.date ||
                            previous.date ||
                            response.period.start_date,

                        month: response.period.month ||
                            previous.month ||
                            response.period.start_date.slice(0, 7),
                    }));
                }
            } catch (requestError) {
                if (!cancelled) {
                    setReport(null);
                    setErrorStatus(
                        requestError.status || null
                    );

                    setError(
                        requestError.message ||
                            'Laporan transaksi belum berhasil dimuat.'
                    );
                }
            } finally {
                if (!cancelled) {
                    setLoading(false);
                }
            }
        }

        loadReport();

        return () => {
            cancelled = true;
        };
    }, [
        user?.id,
        user?.role,
        filters,
        page,
        reload,
    ]);

    function applyFilters(event) {
        event.preventDefault();

        if (loading) {
            return;
        }

        if (
            (draft.type === 'daily' && !draft.date) ||
            (draft.type === 'monthly' && !draft.month)
        ) {
            return;
        }

        setFilters({
            type: draft.type,
            date: draft.type === 'daily' ? draft.date : '',
            month: draft.type === 'monthly' ? draft.month : '',
        });

        setPage(1);
    }

    if (!user) {
        return (
            <section className="wrap page lt-page">
                <h1 className="lt-title">
                    Masuk untuk melihat laporan.
                </h1>

                <p className="lt-intro">
                    Gunakan akun pengelola gerai.
                </p>

                <Link
                    className="lt-button"
                    href="/masuk?next=/admin/laporan"
                >
                    Masuk ke akun
                </Link>
            </section>
        );
    }

    if (user.role !== 'admin') {
        return (
            <section className="wrap page lt-page">
                <h1 className="lt-title">
                    Laporan khusus pengelola gerai.
                </h1>

                <p className="lt-intro">
                    Gunakan Booking saya untuk melihat
                    transaksi booking pelanggan.
                </p>

                <Link
                    className="lt-button"
                    href="/riwayat"
                >
                    Buka booking saya
                </Link>
            </section>
        );
    }

    const summary = report?.summary;
    const pagination = report?.pagination;

    return (
        <section className="wrap page lt-page">
            <header className="lt-header">
                <div>
                    <p className="lt-eyebrow">
                        Area pengelola gerai
                    </p>

                    <h1 className="lt-title">
                        Laporan transaksi.
                    </h1>

                    <p className="lt-intro">
                        Periksa rekap pembayaran pelanggan
                        berdasarkan periode harian atau bulanan.
                        Seluruh waktu menggunakan WIB.
                    </p>
                </div>

                <button
                    className="lt-button lt-secondary"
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
                className="lt-navigation"
                aria-label="Pengelolaan gerai"
            >
                <Link href="/admin">Dashboard</Link>

                <Link href="/admin/booking">
                    Booking dan antrean
                </Link>

                <Link href="/admin/layanan">
                    Layanan gerai
                </Link>

                <Link href="/langganan">
                    Langganan gerai
                </Link>
            </nav>

            <form
                className="lt-filter"
                onSubmit={applyFilters}
            >
                <label className="lt-field">
                    <span>Jenis laporan</span>

                    <select
                        value={draft.type}
                        disabled={loading}
                        onChange={(event) => {
                            setDraft((previous) => ({
                                ...previous,
                                type: event.target.value,
                            }));
                        }}
                    >
                        <option value="daily">Harian</option>
                        <option value="monthly">Bulanan</option>
                    </select>
                </label>

                {draft.type === 'daily' ? (
                    <label className="lt-field">
                        <span>Tanggal verifikasi pembayaran</span>

                        <input
                            type="date"
                            value={draft.date}
                            required
                            disabled={loading}
                            onChange={(event) => {
                                setDraft((previous) => ({
                                    ...previous,
                                    date: event.target.value,
                                }));
                            }}
                        />
                    </label>
                ) : (
                    <label className="lt-field">
                        <span>Bulan verifikasi pembayaran</span>

                        <input
                            type="month"
                            value={draft.month}
                            required
                            disabled={loading}
                            onChange={(event) => {
                                setDraft((previous) => ({
                                    ...previous,
                                    month: event.target.value,
                                }));
                            }}
                        />
                    </label>
                )}

                <button
                    className="lt-button"
                    type="submit"
                    disabled={loading}
                >
                    Tampilkan
                </button>
            </form>

            {error && (
                <div className="lt-error" role="alert">
                    <p>{error}</p>

                    <div className="lt-actions">
                        <button
                            className="lt-button lt-secondary"
                            type="button"
                            disabled={loading}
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
                            <Link href="/masuk?next=/admin/laporan">
                                Masuk kembali
                            </Link>
                        )}
                    </div>
                </div>
            )}

            {loading ? (
                <Busy />
            ) : report ? (
                <>
                    <div className="lt-period">
                        <div>
                            <span>Gerai yang dilaporkan</span>
                            <strong>{report.shop.name}</strong>
                        </div>

                        <p>
                            {report.period.type === 'daily'
                                ? formatDate(
                                    report.period.start_date
                                )
                                : (
                                    formatDate(
                                        report.period.start_date
                                    ) +
                                    ' sampai ' +
                                    formatDate(
                                        report.period.end_date
                                    )
                                )}
                        </p>
                    </div>

                    <div className="lt-summary">
                        <article className="lt-metric">
                            <p>Pembayaran terverifikasi</p>
                            <strong>
                                {rupiah(summary.payments_amount)}
                            </strong>
                            <span>
                                {summary.payments_count} transaksi
                                dalam rekap utama
                            </span>
                        </article>

                        <article className="lt-metric">
                            <p>Booking dibatalkan</p>
                            <strong>
                                {rupiah(
                                    summary.cancelled_payments_amount
                                )}
                            </strong>
                            <span>
                                {summary.cancelled_payments_count}
                                {' transaksi berbayar'}
                            </span>
                        </article>

                        <article className="lt-metric">
                            <p>Perlu peninjauan</p>
                            <strong>
                                {rupiah(
                                    summary.review_payments_amount
                                )}
                            </strong>
                            <span>
                                {summary.review_payments_count}
                                {' transaksi'}
                            </span>
                        </article>

                        <article className="lt-metric">
                            <p>Total catatan transaksi</p>
                            <strong>
                                {summary.transactions_total}
                            </strong>
                            <span>
                                Gabungan kategori pada periode ini
                            </span>
                        </article>
                    </div>

                    <div className="lt-note">
                        Rekap utama mencakup pembayaran booking
                        yang menunggu pelayanan, sedang dilayani,
                        atau sudah selesai. Nominal pembatalan
                        dan peninjauan ditampilkan terpisah.
                        Nominal tersebut tidak menyatakan bahwa
                        pengembalian dana sudah dilakukan.
                        Invoice paket gerai tidak termasuk.
                    </div>

                    {summary.transactions_total === 0 && (
                        <p className="lt-empty-notice" role="status">
                            Belum ada transaksi pembayaran
                            pada periode ini.
                        </p>
                    )}

                    <section className="lt-panel">
                        <h2>Rekap per hari</h2>

                        <p className="lt-help">
                            Mencakup seluruh periode pilihan,
                            termasuk tanggal tanpa transaksi.
                        </p>

                        <p className="lt-scroll-hint">
                            Geser tabel untuk melihat kolom lainnya.
                        </p>

                        <div
                            className="lt-table-wrap lt-daily-wrap"
                            role="region"
                            aria-label="Rekap transaksi per hari"
                            tabIndex={0}
                        >
                            <table className="lt-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Tanggal</th>
                                        <th scope="col">Transaksi utama</th>
                                        <th scope="col">Nominal utama</th>
                                        <th scope="col">Transaksi batal</th>
                                        <th scope="col">Nominal batal</th>
                                        <th scope="col">Transaksi peninjauan</th>
                                        <th scope="col">Nominal peninjauan</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    {report.daily.map((day) => (
                                        <tr key={day.date}>
                                            <td>{formatDate(day.date)}</td>
                                            <td>{day.payments_count}</td>
                                            <td>
                                                {rupiah(day.payments_amount)}
                                            </td>
                                            <td>
                                                {day.cancelled_payments_count}
                                            </td>
                                            <td>
                                                {rupiah(
                                                    day.cancelled_payments_amount
                                                )}
                                            </td>
                                            <td>
                                                {day.review_payments_count}
                                            </td>
                                            <td>
                                                {rupiah(
                                                    day.review_payments_amount
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>

                                <tfoot>
                                    <tr>
                                        <th scope="row">Total periode</th>
                                        <td>{summary.payments_count}</td>
                                        <td>
                                            {rupiah(summary.payments_amount)}
                                        </td>
                                        <td>
                                            {summary.cancelled_payments_count}
                                        </td>
                                        <td>
                                            {rupiah(
                                                summary.cancelled_payments_amount
                                            )}
                                        </td>
                                        <td>
                                            {summary.review_payments_count}
                                        </td>
                                        <td>
                                            {rupiah(
                                                summary.review_payments_amount
                                            )}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </section>

                    <section className="lt-panel">
                        <h2>Daftar transaksi</h2>

                        <p className="lt-help">
                            {pagination.total} transaksi.
                            Halaman {pagination.current_page}
                            {' dari '}
                            {pagination.last_page}.
                            Ringkasan di atas mencakup
                            seluruh periode.
                        </p>

                        <ReportTable
                            rows={report.transactions}
                            columns={transactionColumns}
                            label="Daftar transaksi pembayaran"
                            emptyMessage={
                                'Tidak ada transaksi pada periode pilihan.'
                            }
                        />

                        <nav
                            className="lt-pagination"
                            aria-label="Halaman daftar transaksi"
                        >
                            <button
                                className="lt-button lt-secondary"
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
                                className="lt-button lt-secondary"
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
                    </section>

                    <p className="lt-help">
                        Diperbarui {formatWib(
                            report.server_time
                        )}. Gunakan Muat ulang untuk
                        mengambil data terbaru.
                    </p>
                </>
            ) : null}
        </section>
    );
}