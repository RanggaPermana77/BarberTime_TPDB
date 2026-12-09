import React, { useEffect, useState } from 'react';

import { api, rupiah } from '../api';
import { Busy, Link, Notice } from '../components';

function formatDate(value) {
    if (!value) {
        return '—';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '—';
    }

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(date);
}

function invoiceStatus(status) {
    const labels = {
        pending: 'Menunggu pembayaran',
        paid: 'Lunas',
        expired: 'Kedaluwarsa',
        failed: 'Gagal',
        cancelled: 'Dibatalkan',
    };

    return labels[status] || status || 'Tidak diketahui';
}

function deadlinePassed(invoice) {
    if (!invoice.expires_at) {
        return true;
    }

    const deadline = new Date(invoice.expires_at).getTime();

    return !Number.isFinite(deadline) || deadline <= Date.now();
}

export default function Subscription({ user }) {
    const [data, setData] = useState(null);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState('');
    const [forbidden, setForbidden] = useState(false);

    const [actionError, setActionError] = useState('');
    const [message, setMessage] = useState('');
    const [busyAction, setBusyAction] = useState('');

    const isOwner = user?.role === 'admin';
    const busy = Boolean(busyAction);

    async function fetchSubscription() {
        const response = await api('/subscriptions/current');

        if (
            !response.shop ||
            !Array.isArray(response.invoices)
        ) {
            throw new Error(
                'Informasi langganan yang diterima belum lengkap.'
            );
        }

        return response;
    }

    async function loadSubscription() {
        if (!isOwner) {
            return;
        }

        setLoading(true);
        setError('');
        setForbidden(false);

        try {
            const response = await fetchSubscription();
            setData(response);
        } catch (requestError) {
            setData(null);
            setForbidden(requestError.status === 403);

            setError(
                requestError.status === 401
                    ? 'Sesi masuk sudah berakhir. Silakan masuk kembali.'
                    : requestError.message ||
                        'Informasi langganan belum berhasil dimuat.'
            );
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => {
        if (isOwner) {
            loadSubscription();
        }
    }, [user?.id, user?.role]);

    async function openPayment(invoiceId = null) {
        if (busy) {
            return;
        }

        setBusyAction(
            invoiceId ? `pay-${invoiceId}` : 'prepare-payment'
        );

        setActionError('');
        setMessage('');

        try {
            let targetId = invoiceId;

            if (!targetId) {
                const prepared = await api(
                    '/subscriptions/invoices',
                    {
                        method: 'POST',
                        body: {},
                    }
                );

                targetId = prepared.invoice?.id;

                if (!targetId) {
                    throw new Error(
                        'Invoice pembayaran belum berhasil disiapkan.'
                    );
                }
            }

            const payment = await api(
                `/subscriptions/invoices/${targetId}/payment`,
                {
                    method: 'POST',
                    body: {},
                }
            );

            if (typeof payment.redirect_url !== 'string') {
                throw new Error(
                    'Alamat pembayaran belum tersedia.'
                );
            }

            const paymentUrl = new URL(payment.redirect_url);

            if (
                paymentUrl.protocol !== 'https:' ||
                paymentUrl.hostname !== 'app.sandbox.midtrans.com'
            ) {
                throw new Error(
                    'Alamat pembayaran Sandbox tidak sesuai.'
                );
            }

            window.location.assign(paymentUrl.href);
        } catch (requestError) {
            setActionError(
                requestError.message ||
                    'Pembayaran belum berhasil disiapkan.'
            );
        } finally {
            setBusyAction('');
        }
    }

    async function checkPayment(invoiceId) {
        if (busy) {
            return;
        }

        setBusyAction(`check-${invoiceId}`);
        setActionError('');
        setMessage('');

        try {
            const result = await api(
                `/subscriptions/invoices/${invoiceId}/check-payment`,
                {
                    method: 'POST',
                    body: {},
                }
            );

            setMessage(result.message);

            // Hasil perubahan dibaca kembali dari backend.
            const current = await fetchSubscription();
            setData(current);
        } catch (requestError) {
            setActionError(
                requestError.message ||
                    'Status pembayaran belum berhasil diperiksa.'
            );
        } finally {
            setBusyAction('');
        }
    }

    if (!user) {
        return (
            <section className="wrap sb sl">
                <h1>Masuk sebagai pemilik gerai.</h1>

                <p>
                    Informasi paket dan invoice hanya tersedia
                    untuk pemilik gerai yang sedang masuk.
                </p>

                <div className="sb-actions">
                    <Link
                        className="sb-button"
                        href="/masuk?next=/langganan"
                    >
                        Masuk pengelola
                    </Link>

                    <Link className="sb-link" href="/paket">
                        Lihat paket gerai
                    </Link>
                </div>
            </section>
        );
    }

    if (!isOwner || forbidden) {
        return (
            <section className="wrap sb sl">
                <h1>Akses khusus pemilik gerai.</h1>

                <p>
                    Akun ini tidak memiliki akses ke informasi
                    langganan gerai.
                </p>

                <Link className="sb-link" href="/">
                    Kembali ke beranda
                </Link>
            </section>
        );
    }

    if (loading || (!data && !error)) {
        return (
            <div className="wrap sb">
                <Busy />
            </div>
        );
    }

    if (error || !data) {
        return (
            <section className="wrap sb sl">
                <h1>Langganan gerai</h1>

                <Notice retry={loadSubscription}>
                    {error || 'Informasi langganan belum tersedia.'}
                </Notice>

                <p>
                    <Link
                        className="sb-link"
                        href="/masuk?next=/langganan"
                    >
                        Masuk kembali
                    </Link>
                </p>
            </section>
        );
    }

    const { shop, invoices } = data;
    const active = data.active === true;

    const payableInvoice = invoices.find(
        (invoice) =>
            invoice.status === 'pending' &&
            !deadlinePassed(invoice)
    );

    const paymentButtonLabel = payableInvoice
        ? 'Lanjutkan pembayaran'
        : active
            ? 'Perpanjang paket satu bulan'
            : 'Bayar paket & aktifkan gerai';

    return (
        <div className="wrap sb sl">
            <header className="sl-heading">
                <div>
                    <p className="sb-eyebrow">
                        Area pemilik gerai
                    </p>

                    <h1>Langganan gerai.</h1>

                    <p>
                        Periksa status paket, masa berlaku,
                        dan riwayat invoice gerai milikmu.
                    </p>
                </div>

                <button
                    className="sl-refresh"
                    type="button"
                    disabled={busy}
                    onClick={loadSubscription}
                >
                    Muat ulang data
                </button>
            </header>

            {actionError && (
                <div className="sl-action-notice">
                    <Notice>{actionError}</Notice>
                </div>
            )}

            {message && (
                <div
                    className="sl-feedback"
                    role="status"
                >
                    {message}
                </div>
            )}

            <div className="sl-grid">
                <section
                    className="sb-panel"
                    aria-labelledby="subscription-shop"
                >
                    <p className="sb-eyebrow">
                        Identitas gerai
                    </p>

                    <h2 id="subscription-shop">
                        {shop.name}
                    </h2>

                    <dl className="sl-details">
                        <div>
                            <dt>Alamat</dt>
                            <dd>{shop.address || 'Belum diisi'}</dd>
                        </div>

                        <div>
                            <dt>Halaman gerai</dt>

                            <dd className="sl-break">
                                <Link
                                    className="sb-link"
                                    href={`/b/${encodeURIComponent(shop.slug)}`}
                                >
                                    /b/{shop.slug}
                                </Link>
                            </dd>
                        </div>
                    </dl>

                    <p className="sb-note">
                        Informasi pada halaman ini berasal dari
                        gerai yang terhubung dengan akun pemilik.
                    </p>
                </section>

                <section
                    className="sb-panel"
                    aria-labelledby="subscription-package"
                    aria-busy={busy}
                >
                    <div className="sl-panel-heading">
                        <h2 id="subscription-package">
                            Paket Gerai
                        </h2>

                        <span
                            className={`sl-badge ${
                                active
                                    ? 'sl-badge-active'
                                    : 'sl-badge-inactive'
                            }`}
                        >
                            {active ? 'Aktif' : 'Tidak aktif'}
                        </span>
                    </div>

                    <p className="sb-price">
                        {rupiah(data.price)}
                        <small> / bulan</small>
                    </p>

                    <dl className="sl-details">
                        <div>
                            <dt>Masa berlaku sampai</dt>

                            <dd>
                                {shop.subscription_until
                                    ? formatDate(shop.subscription_until)
                                    : 'Belum ada masa aktif'}
                            </dd>
                        </div>

                        <div>
                            <dt>Perpanjangan</dt>
                            <dd>Manual oleh pemilik</dd>
                        </div>
                    </dl>

                    <div className="sb-callout">
                        <strong>
                            {active
                                ? 'Paket gerai sedang aktif.'
                                : 'Paket gerai belum aktif atau sudah berakhir.'}
                        </strong>

                        <p>
                            {active
                                ? 'Perpanjangan menambahkan satu bulan setelah masa aktif yang masih tersisa.'
                                : 'Masa aktif ditambahkan setelah pembayaran berhasil diverifikasi.'}
                        </p>
                    </div>

                    <button
                        className="sb-button sb-full"
                        type="button"
                        disabled={busy}
                        onClick={() => openPayment()}
                    >
                        {busyAction === 'prepare-payment'
                            ? 'Menyiapkan pembayaran…'
                            : paymentButtonLabel}
                    </button>

                    <p className="sb-note">
                        {payableInvoice
                            ? `Invoice yang tersedia: ${payableInvoice.code}.`
                            : 'Invoice baru disiapkan saat melanjutkan pembayaran.'}
                    </p>

                    <p className="sb-note">
                        Pembayaran menggunakan Midtrans Sandbox.
                        Tidak ada debit otomatis.
                    </p>
                </section>
            </div>

            <section
                className="sl-invoices"
                aria-labelledby="subscription-invoices"
                aria-busy={busy}
            >
                <div className="sl-section-heading">
                    <div>
                        <p className="sb-eyebrow">
                            Catatan tagihan
                        </p>

                        <h2 id="subscription-invoices">
                            Riwayat invoice
                        </h2>
                    </div>

                    <p className="sb-note">
                        Seluruh waktu ditampilkan dalam WIB.
                    </p>
                </div>

                {invoices.length === 0 ? (
                    <div className="sb-panel">
                        <p>Belum ada invoice untuk gerai ini.</p>
                    </div>
                ) : (
                    <div
                        className="sl-table-scroll"
                        role="region"
                        aria-label="Riwayat invoice langganan"
                        tabIndex={0}
                    >
                        <table className="sl-table">
                            <caption className="sl-visually-hidden">
                                Daftar invoice paket gerai
                            </caption>

                            <thead>
                                <tr>
                                    <th scope="col">Invoice</th>
                                    <th scope="col">Tagihan</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">
                                        Batas pembayaran
                                    </th>
                                    <th scope="col">
                                        Waktu verifikasi lunas
                                    </th>
                                    <th scope="col">
                                        Periode paket
                                    </th>
                                    <th scope="col">Tindakan</th>
                                </tr>
                            </thead>

                            <tbody>
                                {invoices.map((invoice) => {
                                    const canPay =
                                        invoice.status === 'pending' &&
                                        !deadlinePassed(invoice);

                                    return (
                                        <tr key={invoice.id}>
                                            <th scope="row">
                                                {invoice.code}
                                            </th>

                                            <td>
                                                {rupiah(invoice.amount)}
                                            </td>

                                            <td>
                                                <span className="sl-invoice-status">
                                                    {invoiceStatus(
                                                        invoice.status
                                                    )}
                                                </span>

                                                {invoice.status === 'pending' &&
                                                    deadlinePassed(invoice) && (
                                                        <small className="sl-deadline">
                                                            Batas waktu terlewati
                                                        </small>
                                                    )}
                                            </td>

                                            <td>
                                                {formatDate(
                                                    invoice.expires_at
                                                )}
                                            </td>

                                            <td>
                                                {formatDate(
                                                    invoice.paid_at
                                                )}
                                            </td>

                                            <td>
                                                {invoice.period_start &&
                                                invoice.period_end ? (
                                                    <>
                                                        {formatDate(
                                                            invoice.period_start
                                                        )}

                                                        <span className="sl-period">
                                                            sampai
                                                        </span>

                                                        {formatDate(
                                                            invoice.period_end
                                                        )}
                                                    </>
                                                ) : (
                                                    'Belum ditetapkan'
                                                )}
                                            </td>

                                            <td>
                                                <div className="sl-row-actions">
                                                    {canPay && (
                                                        <button
                                                            className="sl-action-button"
                                                            type="button"
                                                            disabled={busy}
                                                            onClick={() =>
                                                                openPayment(
                                                                    invoice.id
                                                                )
                                                            }
                                                        >
                                                            {busyAction ===
                                                            `pay-${invoice.id}`
                                                                ? 'Menyiapkan…'
                                                                : 'Bayar'}
                                                        </button>
                                                    )}

                                                    <button
                                                        className="sl-action-button sl-action-secondary"
                                                        type="button"
                                                        disabled={busy}
                                                        onClick={() =>
                                                            checkPayment(
                                                                invoice.id
                                                            )
                                                        }
                                                    >
                                                        {busyAction ===
                                                        `check-${invoice.id}`
                                                            ? 'Memeriksa…'
                                                            : 'Periksa pembayaran'}
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                )}

                <p className="sb-note">
                    Pemeriksaan pembayaran dilakukan oleh backend.
                    Invoice lunas yang diperiksa ulang tidak
                    menambahkan masa aktif lagi.
                </p>
            </section>

            <div className="sl-next">
                <strong>Cara menyelesaikan pembayaran</strong>

                <ol className="sl-instructions">
                    <li>
                        Klik tombol pembayaran untuk membuka
                        Midtrans Sandbox.
                    </li>

                    <li>
                        Pilih metode dan selesaikan simulasi
                        pembayaran.
                    </li>

                    <li>
                        Kembali ke halaman langganan BarberTime.
                    </li>

                    <li>
                        Klik Periksa pembayaran pada invoice
                        yang sama untuk memverifikasi hasilnya.
                    </li>
                </ol>

                <p>
                    Muat ulang data hanya membaca informasi
                    yang tersimpan. Gunakan Periksa pembayaran
                    untuk mengambil status terbaru dari Midtrans.
                </p>
            </div>
        </div>
    );
}