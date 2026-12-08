import React, { useEffect, useRef, useState } from 'react';
import { api } from '../api';
import { Link, Notice } from '../components';

export default function Recovery({ reset = false, meta }) {
    const params = new URLSearchParams(window.location.search);

    const [form, setForm] = useState({
        email: params.get('email') || '',
        token: params.get('token') || '',
        password: '',
        password_confirmation: '',
    });

    const [result, setResult] = useState({});
    const [busy, setBusy] = useState(false);
    const [show, setShow] = useState(false);

    const errorRef = useRef(null);

    useEffect(() => {
        if (result.error) {
            errorRef.current?.focus();
        }
    }, [result.error]);

    function update(event) {
        setForm({
            ...form,
            [event.target.name]: event.target.value,
        });
    }

    async function submit(event) {
        event.preventDefault();

        setBusy(true);
        setResult({});

        try {
            const data = await api(
                reset ? '/reset-password' : '/forgot-password',
                {
                    method: 'POST',
                    body: reset
                        ? form
                        : { email: form.email },
                }
            );

            setResult({
                message: data.message,
            });

            setForm((current) => ({
                ...current,
                password: '',
                password_confirmation: '',
            }));
        } catch (exception) {
            setResult({
                error: exception.message,
                fields: exception.fields || {},
            });
        } finally {
            setBusy(false);
        }
    }

    function field(name, label, type, autoComplete) {
        const isPassword = name.includes('password');

        return (
            <label className="field" key={name}>
                {label}

                <input
                    name={name}
                    type={type}
                    value={form[name]}
                    onChange={update}
                    autoComplete={autoComplete}
                    required
                    disabled={busy}
                    minLength={isPassword ? 8 : undefined}
                    maxLength={isPassword ? 128 : 255}
                    aria-invalid={Boolean(result.fields?.[name])}
                    aria-describedby={
                        result.fields?.[name]
                            ? `recovery-${name}-error`
                            : undefined
                    }
                />

                {result.fields?.[name] && (
                    <small
                        id={`recovery-${name}-error`}
                        className="field-error"
                    >
                        {result.fields[name][0]}
                    </small>
                )}
            </label>
        );
    }

    return (
        <section className="auth-layout wrap">
            <div className="auth-intro">
                <p className="overline">Akses akun</p>

                <h1>
                    {reset ? 'Kata sandi baru' : 'Lupa kata sandi?'}
                </h1>

                <p>
                    {reset
                        ? 'Gunakan kata sandi minimal 8 karakter yang belum kamu pakai di akun lain.'
                        : 'Masukkan email yang kamu gunakan saat mendaftar untuk mendapatkan tautan pemulihan.'}
                </p>

                <Link className="underlined-link" href="/masuk">
                    Kembali ke halaman masuk
                </Link>
            </div>

            <div className="auth-form-paper">
                <h2>
                    {reset ? 'Atur ulang kata sandi' : 'Pulihkan akun'}
                </h2>

                {meta.email_mode === 'log' && (
                    <Notice type="info">
                        Mode pengembangan: tautan pemulihan dicatat
                        di log Laravel, bukan dikirim ke inbox email.
                    </Notice>
                )}

                {result.error && (
                    <div ref={errorRef} tabIndex={-1}>
                        <Notice>{result.error}</Notice>
                    </div>
                )}

                {result.message ? (
                    <>
                        <Notice type="success">
                            {result.message}
                        </Notice>

                        <Link
                            className="button"
                            href={
                                reset
                                    ? '/masuk'
                                    : '/lupa-kata-sandi'
                            }
                        >
                            {reset ? 'Masuk ke akun' : 'Kirim ulang tautan'}
                        </Link>
                    </>
                ) : (
                    <form onSubmit={submit}>
                        {field(
                            'email',
                            'Email terdaftar',
                            'email',
                            'email'
                        )}

                        {reset && (
                            <>
                                {!form.token && (
                                    <Notice>
                                        Tautan pemulihan belum lengkap.{' '}
                                        <Link
                                            className="underlined-link"
                                            href="/lupa-kata-sandi"
                                        >
                                            Minta tautan baru
                                        </Link>.
                                    </Notice>
                                )}

                                {field(
                                    'password',
                                    'Kata sandi baru',
                                    show ? 'text' : 'password',
                                    'new-password'
                                )}

                                {field(
                                    'password_confirmation',
                                    'Ulangi kata sandi baru',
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
                            </>
                        )}

                        <button
                            type="submit"
                            className="button full"
                            disabled={busy || (reset && !form.token)}
                        >
                            {busy
                                ? 'Memproses…'
                                : reset
                                    ? 'Simpan kata sandi baru'
                                    : 'Kirim tautan pemulihan'}
                        </button>
                    </form>
                )}
            </div>
        </section>
    );
}