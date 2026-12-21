import React, { useEffect, useRef, useState } from 'react';
import { api } from '../api';
import { Busy, Link } from '../components';

function validateResponse(data) {
    if (
        !Number.isInteger(data?.shop?.id) ||
        typeof data.shop.name !== 'string' ||
        typeof data.shop.address !== 'string' ||
        typeof data.shop.slug !== 'string' ||
        data.shop.booking_path !==
            `/b/${data.shop.slug}/booking` ||
        typeof data.shop_active !== 'boolean'
    ) {
        throw new Error(
            'Data profil gerai belum lengkap. Silakan muat ulang.'
        );
    }

    return data;
}

export default function ProfilGerai({
    user,
    onShopUpdated,
}) {
    const [profile, setProfile] = useState(null);

    const [form, setForm] = useState({
        name: '',
        address: '',
    });

    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [reload, setReload] = useState(0);

    const [error, setError] = useState('');
    const [errorStatus, setErrorStatus] = useState(null);
    const [fields, setFields] = useState({});
    const [success, setSuccess] = useState('');

    const errorRef = useRef(null);

    useEffect(() => {
        if (user?.role !== 'admin') {
            return;
        }

        let cancelled = false;

        async function load() {
            setLoading(true);
            setError('');
            setErrorStatus(null);
            setFields({});
            setSuccess('');

            try {
                const data = validateResponse(
                    await api('/owner/shop')
                );

                if (cancelled) {
                    return;
                }

                setProfile(data);

                setForm({
                    name: data.shop.name,
                    address: data.shop.address,
                });
            } catch (exception) {
                if (cancelled) {
                    return;
                }

                setProfile(null);
                setError(
                    exception.message ||
                        'Profil gerai belum berhasil dimuat.'
                );
                setErrorStatus(exception.status || null);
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
    }, [user?.id, user?.role, reload]);

    useEffect(() => {
        if (error) {
            errorRef.current?.focus();
        }
    }, [error]);

    async function submit(event) {
        event.preventDefault();

        if (loading || saving || !profile) {
            return;
        }

        setSaving(true);
        setError('');
        setErrorStatus(null);
        setFields({});
        setSuccess('');

        try {
            const data = validateResponse(
                await api('/owner/shop', {
                    method: 'PATCH',
                    body: {
                        name: form.name,
                        address: form.address,
                    },
                })
            );

            setProfile(data);

            setForm({
                name: data.shop.name,
                address: data.shop.address,
            });

            onShopUpdated?.(
                data.shop,
                data.shop_active
            );

            setSuccess(
                data.message ||
                    'Profil gerai berhasil disimpan.'
            );
        } catch (exception) {
            setError(
                exception.message ||
                    'Profil gerai belum berhasil disimpan.'
            );
            setErrorStatus(exception.status || null);
            setFields(exception.fields || {});
        } finally {
            setSaving(false);
        }
    }

    function changeField(event) {
        const { name, value } = event.target;

        setForm((previous) => ({
            ...previous,
            [name]: value,
        }));

        setSuccess('');
    }

    const busy = loading || saving;

    if (!user) {
        return (
            <section className="wrap page pgr-page">
                <p className="overline">Area pengelola gerai</p>

                <h1>Masuk untuk mengelola profil gerai.</h1>

                <p>
                    Gunakan akun pengelola yang terhubung
                    dengan gerai kamu.
                </p>

                <Link
                    className="button"
                    href="/masuk?next=/admin/profil-gerai"
                >
                    Masuk sebagai pengelola
                </Link>
            </section>
        );
    }

    if (user.role !== 'admin') {
        return (
            <section className="wrap page pgr-page">
                <p className="overline">Area pengelola gerai</p>

                <h1>Profil gerai khusus pengelola.</h1>

                <p>
                    Akun pelanggan dapat mengelola informasi
                    pribadi melalui halaman akun.
                </p>

                <Link className="button" href="/akun">
                    Buka akun saya
                </Link>
            </section>
        );
    }

    return (
        <section className="wrap page pgr-page">
            <div className="pgr-heading">
                <div>
                    <p className="overline">
                        Area pengelola gerai
                    </p>

                    <h1>Profil gerai.</h1>

                    <p>
                        Kelola nama dan alamat yang digunakan
                        sebagai identitas gerai kamu.
                    </p>
                </div>

                <button
                    type="button"
                    className="button button-outline"
                    disabled={busy}
                    onClick={() => {
                        setReload((value) => value + 1);
                    }}
                >
                    {loading ? 'Memuat…' : 'Muat ulang'}
                </button>
            </div>

            <nav
                className="pgr-nav"
                aria-label="Navigasi pengelola gerai"
            >
                <Link href="/admin">Dashboard</Link>
                <Link href="/admin/booking">
                    Booking dan antrean
                </Link>
                <Link href="/admin/layanan">
                    Layanan gerai
                </Link>
                <Link href="/admin/jadwal">
                    Jadwal gerai
                </Link>
                <Link href="/admin/laporan">
                    Laporan transaksi
                </Link>
                <Link href="/langganan">
                    Langganan gerai
                </Link>
            </nav>

            {error && (
                <div
                    className="pgr-message pgr-error"
                    role="alert"
                    ref={errorRef}
                    tabIndex={-1}
                >
                    <p>{error}</p>

                    {errorStatus === 401 ? (
                        <Link href="/masuk?next=/admin/profil-gerai">
                            Masuk kembali
                        </Link>
                    ) : !profile ? (
                        <button
                            type="button"
                            className="button button-outline"
                            disabled={busy}
                            onClick={() => {
                                setReload((value) => value + 1);
                            }}
                        >
                            Coba kembali
                        </button>
                    ) : null}
                </div>
            )}

            {success && (
                <div
                    className="pgr-message pgr-success"
                    role="status"
                >
                    {success}
                </div>
            )}

            {loading ? (
                <Busy />
            ) : profile ? (
                <div className="pgr-grid">
                    <section
                        className="pgr-panel"
                        aria-labelledby="pgr-form-title"
                    >
                        <h2 id="pgr-form-title">
                            Informasi gerai
                        </h2>

                        <p className="pgr-muted">
                            Nama dan alamat ini digunakan pada
                            informasi gerai dan booking.
                        </p>

                        <form onSubmit={submit}>
                            <label
                                className="field"
                                htmlFor="pgr-name"
                            >
                                Nama gerai

                                <input
                                    id="pgr-name"
                                    name="name"
                                    type="text"
                                    autoComplete="organization"
                                    value={form.name}
                                    required
                                    maxLength={255}
                                    disabled={saving}
                                    aria-invalid={
                                        Boolean(fields.name)
                                    }
                                    aria-describedby={
                                        fields.name
                                            ? 'pgr-name-error'
                                            : undefined
                                    }
                                    onChange={changeField}
                                />

                                {fields.name && (
                                    <small
                                        className="field-error"
                                        id="pgr-name-error"
                                    >
                                        {fields.name[0]}
                                    </small>
                                )}
                            </label>

                            <label
                                className="field"
                                htmlFor="pgr-address"
                            >
                                Alamat gerai

                                <textarea
                                    id="pgr-address"
                                    name="address"
                                    autoComplete="street-address"
                                    value={form.address}
                                    required
                                    rows={5}
                                    maxLength={2000}
                                    disabled={saving}
                                    aria-invalid={
                                        Boolean(fields.address)
                                    }
                                    aria-describedby={
                                        fields.address
                                            ? 'pgr-address-error'
                                            : undefined
                                    }
                                    onChange={changeField}
                                />

                                {fields.address && (
                                    <small
                                        className="field-error"
                                        id="pgr-address-error"
                                    >
                                        {fields.address[0]}
                                    </small>
                                )}
                            </label>

                            <button
                                type="submit"
                                className="button"
                                disabled={saving}
                            >
                                {saving
                                    ? 'Menyimpan…'
                                    : 'Simpan profil gerai'}
                            </button>
                        </form>
                    </section>

                    <aside
                        className="pgr-panel"
                        aria-labelledby="pgr-booking-title"
                    >
                        <h2 id="pgr-booking-title">
                            Halaman booking gerai
                        </h2>

                        <p className="pgr-muted">
                            Bagikan tautan ini agar pelanggan
                            dapat membuka booking di gerai kamu.
                        </p>

                        <label
                            className="field"
                            htmlFor="pgr-booking-url"
                        >
                            Tautan booking

                            <input
                                id="pgr-booking-url"
                                type="text"
                                readOnly
                                value={
                                    window.location.origin +
                                    profile.shop.booking_path
                                }
                                onFocus={(event) => {
                                    event.target.select();
                                }}
                            />
                        </label>

                        <p className="pgr-muted">
                            Pilih tautan di atas, lalu salin
                            untuk membagikannya.
                        </p>

                        <Link
                            className="button button-outline"
                            href={profile.shop.booking_path}
                        >
                            Buka halaman booking
                        </Link>

                        <dl className="pgr-details">
                            <div>
                                <dt>Slug gerai</dt>
                                <dd>{profile.shop.slug}</dd>
                            </div>

                            <div>
                                <dt>Status paket</dt>
                                <dd>
                                    {profile.shop_active
                                        ? 'Aktif'
                                        : 'Tidak aktif'}
                                </dd>
                            </div>
                        </dl>

                        <p className="pgr-muted">
                            Slug tetap dipertahankan ketika
                            nama atau alamat diubah, sehingga
                            tautan booking tetap berlaku.
                        </p>

                        {!profile.shop_active && (
                            <div className="pgr-message pgr-info">
                                <p>
                                    Profil tetap dapat diperbarui.
                                    Aktifkan paket agar gerai dapat
                                    menerima booking baru.
                                </p>

                                <Link href="/langganan">
                                    Periksa langganan
                                </Link>
                            </div>
                        )}
                    </aside>
                </div>
            ) : null}
        </section>
    );
}