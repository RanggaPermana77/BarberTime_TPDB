import React, { useEffect, useRef, useState } from 'react';
import { api } from '../api';
import { Link, Notice } from '../components';

function getSafeNext() {
    const value = new URLSearchParams(
        window.location.search
    ).get('next');

    if (!value || !value.startsWith('/')) {
        return '/';
    }

    try {
        const target = new URL(value, window.location.origin);

        if (target.origin !== window.location.origin) {
            return '/';
        }

        return target.pathname + target.search + target.hash;
    } catch {
        return '/';
    }
}

export default function AuthPage({
    register = false,
    user,
    onAuthenticated,
}) {
    const [form, setForm] = useState({
        name: '',
        email: '',
        phone: '',
        password: '',
        password_confirmation: '',
    });

    const [error, setError] = useState('');
    const [fields, setFields] = useState({});
    const [busy, setBusy] = useState(false);
    const [show, setShow] = useState(false);

    const errorRef = useRef(null);
    const safeNext = getSafeNext();

    useEffect(() => {
        if (error) {
            errorRef.current?.focus();
        }
    }, [error]);

    async function submit(event) {
        event.preventDefault();

        setBusy(true);
        setError('');
        setFields({});

        try {
            const data = await api(
                register ? '/register' : '/login',
                {
                    method: 'POST',
                    body: form,
                }
            );

            await onAuthenticated(data.user, safeNext);
        } catch (exception) {
            setError(exception.message);
            setFields(exception.fields || {});
        } finally {
            setBusy(false);
        }
    }

    function input(name, label, type, autoComplete) {
        const maxLength = name.includes('password')
            ? 128
            : name === 'phone'
                ? 25
                : 255;

        return (
            <label className="field" key={name}>
                {label}

                <input
                    name={name}
                    type={type}
                    autoComplete={autoComplete}
                    value={form[name]}
                    required
                    disabled={busy}
                    minLength={
                        name.includes('password') && register
                            ? 8
                            : undefined
                    }
                    maxLength={maxLength}
                    aria-invalid={Boolean(fields[name])}
                    aria-describedby={
                        fields[name]
                            ? `error-${name}`
                            : undefined
                    }
                    onChange={(event) => {
                        setForm({
                            ...form,
                            [name]: event.target.value,
                        });
                    }}
                />

                {fields[name] && (
                    <small
                        className="field-error"
                        id={`error-${name}`}
                    >
                        {fields[name][0]}
                    </small>
                )}
            </label>
        );
    }

    if (user) {
        return (
            <section className="page wrap">
                <h1>Kamu sudah masuk.</h1>

                <Link className="button" href="/">
                    Kembali ke beranda
                </Link>
            </section>
        );
    }

    return (
        <section className="auth-layout wrap">
            <div className="auth-intro">
                <p className="overline">BarberTime</p>

                <h1>
                    {register ? (
                        <>
                            Satu akun.
                            <br />
                            <em>Jadwal lebih rapi.</em>
                        </>
                    ) : (
                        <>
                            Kembali untuk
                            <br />
                            <em>jadwal berikutnya.</em>
                        </>
                    )}
                </h1>

                <p>
                    {register
                        ? 'Simpan booking, bayar penuh, dan lihat tiket kunjunganmu dalam satu tempat.'
                        : 'Masuk untuk melanjutkan booking atau melihat tiket kunjunganmu.'}
                </p>

                <div className="auth-line" />
            </div>

            <div className="auth-form-paper">
                <h2>
                    {register
                        ? 'Buat akun pelanggan'
                        : 'Masuk ke akunmu'}
                </h2>

                <p>
                    {register
                        ? 'Sudah punya akun?'
                        : 'Belum punya akun?'}{' '}

                    <Link
                        href={
                            `${register ? '/masuk' : '/daftar'}`
                            + `?next=${encodeURIComponent(safeNext)}`
                        }
                    >
                        {register ? 'Masuk di sini' : 'Daftar di sini'}
                    </Link>
                </p>

                <form onSubmit={submit}>
                    {error && (
                        <div ref={errorRef} tabIndex={-1}>
                            <Notice>{error}</Notice>
                        </div>
                    )}

                    {register && input(
                        'name',
                        'Nama lengkap',
                        'text',
                        'name'
                    )}

                    {input('email', 'Email', 'email', 'email')}

                    {register && input(
                        'phone',
                        'Nomor telepon',
                        'tel',
                        'tel'
                    )}

                    {input(
                        'password',
                        'Kata sandi',
                        show ? 'text' : 'password',
                        register ? 'new-password' : 'current-password'
                    )}

                    {register && input(
                        'password_confirmation',
                        'Ulangi kata sandi',
                        show ? 'text' : 'password',
                        'new-password'
                    )}

                    <label className="checkbox-label">
                        <input
                            type="checkbox"
                            checked={show}
                            disabled={busy}
                            onChange={(event) => {
                                setShow(event.target.checked);
                            }}
                        />
                        Tampilkan kata sandi
                    </label>

                    {!register && (
                        <p>
                            <Link
                                className="underlined-link"
                                href="/lupa-kata-sandi"
                            >
                                Lupa kata sandi?
                            </Link>
                        </p>
                    )}

                    <button
                        type="submit"
                        className="button full"
                        disabled={busy}
                    >
                        {busy
                            ? 'Mohon tunggu…'
                            : register
                                ? 'Buat akun'
                                : 'Masuk'}
                    </button>
                </form>

                <p className="legal-note">
                    Data akun digunakan untuk mengelola kunjunganmu.
                    Baca{' '}
                    <Link href="/privasi">
                        informasi privasi
                    </Link>.
                </p>
            </div>
        </section>
    );
}