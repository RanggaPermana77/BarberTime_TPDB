import React, { useEffect, useRef, useState } from 'react';

import { api, rupiah } from '../api';
import { Busy, Link, Notice } from '../components';

const initialForm = {
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
    shop_name: '',
    slug: '',
    address: '',
    terms: false,
};

function makeSlug(value) {
    return value
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 60);
}

export default function ShopRegistration({ user, onRegistered }) {
    const [form, setForm] = useState(initialForm);
    const [plan, setPlan] = useState(null);

    const [loading, setLoading] = useState(true);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');
    const [fields, setFields] = useState({});
    const [showPassword, setShowPassword] = useState(false);
    const [slugEdited, setSlugEdited] = useState(false);
    const [result, setResult] = useState(null);

    const errorRef = useRef(null);
    const successRef = useRef(null);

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

    useEffect(() => {
        if (error) {
            errorRef.current?.focus();
        }
    }, [error]);

    useEffect(() => {
        if (result) {
            successRef.current?.focus();
        }
    }, [result]);

    function updateField(event) {
        const { name, value, type, checked } = event.target;
        const nextValue = type === 'checkbox' ? checked : value;

        setForm((current) => {
            const next = {
                ...current,
                [name]: nextValue,
            };

            if (name === 'shop_name' && !slugEdited) {
                next.slug = makeSlug(value);
            }

            return next;
        });

        setFields((current) => ({
            ...current,
            [name]: undefined,
        }));
    }

    function updateSlug(event) {
        setSlugEdited(true);

        setForm((current) => ({
            ...current,
            slug: event.target.value.toLowerCase(),
        }));

        setFields((current) => ({
            ...current,
            slug: undefined,
        }));
    }

    function fieldError(name) {
        const messages = fields[name];

        if (!messages) {
            return null;
        }

        return (
            <small
                className="sr-field-error"
                id={`registration-${name}-error`}
            >
                {Array.isArray(messages) ? messages[0] : messages}
            </small>
        );
    }

    function accessibility(name) {
        return {
            'aria-invalid': fields[name] ? true : undefined,
            'aria-describedby': fields[name]
                ? `registration-${name}-error`
                : undefined,
        };
    }

    async function submit(event) {
        event.preventDefault();

        if (busy) {
            return;
        }

        setError('');
        setFields({});

        if (form.password !== form.password_confirmation) {
            setFields({
                password_confirmation: [
                    'Konfirmasi kata sandi belum sesuai.',
                ],
            });

            setError('Periksa kembali konfirmasi kata sandi.');
            return;
        }

        if (!form.terms) {
            setError(
                'Setujui ketentuan pendaftaran paket sebelum melanjutkan.'
            );
            return;
        }

        setBusy(true);

        try {
            const data = await api('/subscriptions/register', {
                method: 'POST',
                body: {
                    name: form.name.trim(),
                    email: form.email.trim().toLowerCase(),
                    phone: form.phone.trim(),
                    password: form.password,
                    password_confirmation: form.password_confirmation,
                    shop_name: form.shop_name.trim(),
                    slug: form.slug.trim(),
                    address: form.address.trim(),
                    terms: form.terms,
                },
            });

            setResult(data);

            setForm((current) => ({
                ...current,
                password: '',
                password_confirmation: '',
            }));

            setShowPassword(false);
            onRegistered?.(data.user);
        } catch (requestError) {
            setFields(requestError.fields || {});

            setError(
                requestError.message ||
                    'Pendaftaran belum berhasil. Silakan coba kembali.'
            );
        } finally {
            setBusy(false);
        }
    }

    if (result) {
        return (
            <section className="wrap sb sr">
                <div
                    className="sr-success"
                    ref={successRef}
                    tabIndex={-1}
                >
                    <p className="sb-eyebrow">
                        Pendaftaran gerai
                    </p>

                    <h1>Gerai berhasil didaftarkan.</h1>

                    <p role="status">
                        Akun pemilik dan gerai sudah dibuat.
                        Paket belum aktif karena pembayaran
                        belum tervalidasi.
                    </p>

                    <dl className="sr-summary">
                        <div>
                            <dt>Nama gerai</dt>
                            <dd>{result.shop.name}</dd>
                        </div>

                        <div>
                            <dt>Alamat halaman gerai</dt>
                            <dd className="sr-break">
                                /b/{result.shop.slug}
                            </dd>
                        </div>

                        <div>
                            <dt>Kode invoice</dt>
                            <dd className="sr-break">
                                {result.invoice.code}
                            </dd>
                        </div>

                        <div>
                            <dt>Tagihan paket</dt>
                            <dd>
                                {rupiah(result.invoice.amount)}
                            </dd>
                        </div>

                        <div>
                            <dt>Status invoice</dt>
                            <dd>Menunggu pembayaran</dd>
                        </div>
                    </dl>

                    <p className="sb-note">
                        Jadwal awal gerai dibuat dalam keadaan
                        tertutup. Pengaturan jadwal dan pembayaran
                        paket dilanjutkan pada tahap berikutnya.
                    </p>

                    <Link className="sb-button" href="/paket">
                        Kembali ke informasi paket
                    </Link>
                </div>
            </section>
        );
    }

    if (user) {
        return (
            <section className="wrap sb sr">
                <h1>
                    {user.role === 'admin'
                        ? 'Kamu sudah masuk sebagai pengelola.'
                        : 'Kamu sedang masuk sebagai pelanggan.'}
                </h1>

                <p>
                    Pendaftaran ini membuat akun pemilik gerai baru.
                    Untuk mendaftarkan akun pemilik baru, keluar
                    terlebih dahulu melalui tombol Keluar di navbar.
                </p>

                <Link className="sb-link" href="/paket">
                    Kembali ke informasi paket
                </Link>
            </section>
        );
    }

    if (loading) {
        return (
            <div className="wrap sb">
                <Busy />
            </div>
        );
    }

    if (!plan) {
        return (
            <div className="wrap sb">
                <Notice retry={loadPlan}>
                    {error || 'Informasi paket belum tersedia.'}
                </Notice>
            </div>
        );
    }

    return (
        <div className="wrap sb sr">
            <Link className="sb-link" href="/paket">
                Kembali ke paket gerai
            </Link>

            <header className="sr-heading">
                <p className="sb-eyebrow">
                    Pendaftaran pemilik dan gerai
                </p>

                <h1>
                    Mulai dari gerainya.
                    <br />
                    Rapikan setiap kunjungan.
                </h1>

                <p>
                    Buat akun pemilik dan identitas gerai.
                    Aktivasi paket dilakukan setelah pembayaran
                    berhasil tervalidasi.
                </p>
            </header>

            <div className="sr-grid">
                <form
                    className="sb-panel sr-form"
                    onSubmit={submit}
                    aria-busy={busy}
                >
                    {error && (
                        <div
                            ref={errorRef}
                            tabIndex={-1}
                            className="sr-error"
                        >
                            <Notice>{error}</Notice>
                        </div>
                    )}

                    <fieldset disabled={busy}>
                        <legend>Data pemilik</legend>

                        <label htmlFor="owner-name">
                            Nama lengkap
                        </label>

                        <input
                            id="owner-name"
                            name="name"
                            value={form.name}
                            onChange={updateField}
                            autoComplete="name"
                            maxLength={255}
                            required
                            {...accessibility('name')}
                        />

                        {fieldError('name')}

                        <label htmlFor="owner-email">
                            Email
                        </label>

                        <input
                            id="owner-email"
                            name="email"
                            type="email"
                            value={form.email}
                            onChange={updateField}
                            autoComplete="email"
                            maxLength={255}
                            required
                            {...accessibility('email')}
                        />

                        {fieldError('email')}

                        <label htmlFor="owner-phone">
                            Nomor telepon
                        </label>

                        <input
                            id="owner-phone"
                            name="phone"
                            type="tel"
                            value={form.phone}
                            onChange={updateField}
                            autoComplete="tel"
                            minLength={8}
                            maxLength={25}
                            pattern="[+0-9 \-]{8,25}"
                            required
                            {...accessibility('phone')}
                        />

                        {fieldError('phone')}

                        <small className="sr-help">
                            Gunakan angka, tanda +, spasi, atau tanda -.
                        </small>

                        <label htmlFor="owner-password">
                            Kata sandi
                        </label>

                        <input
                            id="owner-password"
                            name="password"
                            type={showPassword ? 'text' : 'password'}
                            value={form.password}
                            onChange={updateField}
                            autoComplete="new-password"
                            minLength={8}
                            maxLength={128}
                            required
                            {...accessibility('password')}
                        />

                        {fieldError('password')}

                        <small className="sr-help">
                            Minimal 8 karakter.
                        </small>

                        <label htmlFor="owner-password-confirmation">
                            Ulangi kata sandi
                        </label>

                        <input
                            id="owner-password-confirmation"
                            name="password_confirmation"
                            type={showPassword ? 'text' : 'password'}
                            value={form.password_confirmation}
                            onChange={updateField}
                            autoComplete="new-password"
                            minLength={8}
                            maxLength={128}
                            required
                            {...accessibility('password_confirmation')}
                        />

                        {fieldError('password_confirmation')}

                        <label className="sr-check">
                            <input
                                type="checkbox"
                                checked={showPassword}
                                onChange={(event) =>
                                    setShowPassword(event.target.checked)
                                }
                            />

                            <span>Tampilkan kata sandi</span>
                        </label>
                    </fieldset>

                    <fieldset disabled={busy}>
                        <legend>Identitas gerai</legend>

                        <label htmlFor="shop-name">
                            Nama gerai
                        </label>

                        <input
                            id="shop-name"
                            name="shop_name"
                            value={form.shop_name}
                            onChange={updateField}
                            maxLength={255}
                            required
                            {...accessibility('shop_name')}
                        />

                        {fieldError('shop_name')}

                        <label htmlFor="shop-slug">
                            Alamat halaman gerai
                        </label>

                        <input
                            id="shop-slug"
                            name="slug"
                            value={form.slug}
                            onChange={updateSlug}
                            pattern="[a-z0-9]+(-[a-z0-9]+)*"
                            maxLength={60}
                            spellCheck={false}
                            autoCapitalize="none"
                            required
                            {...accessibility('slug')}
                        />

                        {fieldError('slug')}

                        <small className="sr-help sr-break">
                            Pratinjau: /b/{form.slug || 'nama-geraimu'}
                        </small>

                        <small className="sr-help">
                            Gunakan huruf kecil, angka, dan tanda
                            hubung di antara kata.
                        </small>

                        <label htmlFor="shop-address">
                            Alamat gerai
                        </label>

                        <textarea
                            id="shop-address"
                            name="address"
                            value={form.address}
                            onChange={updateField}
                            rows={4}
                            maxLength={1000}
                            autoComplete="street-address"
                            required
                            {...accessibility('address')}
                        />

                        {fieldError('address')}
                    </fieldset>

                    <fieldset disabled={busy}>
                        <legend className="sr-visually-hidden">
                            Persetujuan dan pendaftaran
                        </legend>

                        <label className="sr-check sr-terms">
                            <input
                                name="terms"
                                type="checkbox"
                                checked={form.terms}
                                onChange={updateField}
                                required
                                {...accessibility('terms')}
                            />

                            <span>
                                Saya menyetujui pendaftaran Paket
                                Gerai dengan biaya{' '}
                                {rupiah(plan.price)} per bulan.
                                Paket aktif setelah pembayaran
                                tervalidasi dan perpanjangan
                                dilakukan secara manual.
                            </span>
                        </label>

                        {fieldError('terms')}

                        <button
                            className="sb-button sb-full"
                            type="submit"
                            disabled={busy}
                        >
                            {busy
                                ? 'Mendaftarkan gerai…'
                                : 'Daftarkan gerai'}
                        </button>

                        <p className="sb-note">
                            Sudah memiliki akun pemilik?{' '}
                            <Link
                                className="sb-link"
                                href="/masuk?next=/langganan"
                            >
                                Masuk di sini
                            </Link>
                        </p>
                    </fieldset>
                </form>

                <aside
                    className="sb-panel sr-package"
                    aria-labelledby="registration-package"
                >
                    <p className="sb-eyebrow">
                        Ringkasan paket
                    </p>

                    <h2 id="registration-package">
                        Paket Gerai
                    </h2>

                    <p className="sb-price">
                        {rupiah(plan.price)}
                        <small> / bulan</small>
                    </p>

                    <ul className="sb-features">
                        <li>Untuk 1 gerai barbershop</li>
                        <li>Akun pemilik dan identitas gerai</li>
                        <li>Link halaman khusus gerai</li>
                        <li>Pengelolaan layanan dan jadwal</li>
                        <li>Pengelolaan booking dan antrean</li>
                    </ul>

                    <div className="sb-callout">
                        <strong>
                            Pendaftaran belum mengaktifkan paket.
                        </strong>

                        <p>
                            Invoice dibuat setelah pendaftaran
                            berhasil. Paket aktif setelah
                            pembayaran tervalidasi.
                        </p>
                    </div>

                    <p className="sb-note">
                        Tidak ada debit otomatis. Jangan
                        membagikan kata sandi akun pemilik.
                    </p>
                </aside>
            </div>
        </div>
    );
}