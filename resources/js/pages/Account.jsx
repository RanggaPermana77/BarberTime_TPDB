import React, { useState } from 'react';
import { api } from '../api';
import { Link, Notice } from '../components';

function FormField({
    name,
    label,
    value,
    onChange,
    errors,
    type = 'text',
    autoComplete,
    ...props
}) {
    return (
        <label className="field">
            {label}

            <input
                name={name}
                type={type}
                value={value}
                onChange={onChange}
                autoComplete={autoComplete}
                required
                aria-invalid={Boolean(errors?.[name])}
                aria-describedby={
                    errors?.[name]
                        ? `field-${name}-error`
                        : undefined
                }
                {...props}
            />

            {errors?.[name] && (
                <small
                    id={`field-${name}-error`}
                    className="field-error"
                >
                    {errors[name][0]}
                </small>
            )}
        </label>
    );
}

export default function Account({ user, onUserUpdated }) {
    const [profile, setProfile] = useState({
        name: user?.name || '',
        email: user?.email || '',
        phone: user?.phone || '',
    });

    const [password, setPassword] = useState({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const [result, setResult] = useState({});
    const [busy, setBusy] = useState('');
    const [show, setShow] = useState(false);

    function changeProfile(event) {
        setProfile({
            ...profile,
            [event.target.name]: event.target.value,
        });
    }

    function changePassword(event) {
        setPassword({
            ...password,
            [event.target.name]: event.target.value,
        });
    }

    async function save(event, section) {
        event.preventDefault();

        setBusy(section);
        setResult({ section });

        try {
            const isProfile = section === 'profile';

            const data = await api(
                isProfile ? '/profile' : '/profile/password',
                {
                    method: isProfile ? 'PATCH' : 'PUT',
                    body: isProfile ? profile : password,
                }
            );

            if (isProfile) {
                onUserUpdated(data.user);

                setProfile({
                    name: data.user.name,
                    email: data.user.email,
                    phone: data.user.phone || '',
                });
            } else {
                setPassword({
                    current_password: '',
                    password: '',
                    password_confirmation: '',
                });
            }

            setResult({
                section,
                message: data.message,
            });
        } catch (exception) {
            setResult({
                section,
                error: exception.message,
                fields: exception.fields || {},
            });
        } finally {
            setBusy('');
        }
    }

    function feedback(section) {
        if (
            result.section !== section
            || (!result.error && !result.message)
        ) {
            return null;
        }

        return (
            <Notice type={result.error ? 'error' : 'success'}>
                {result.error || result.message}
            </Notice>
        );
    }

    if (!user) {
        return (
            <section className="page wrap">
                <p className="overline">Akun pelanggan</p>

                <h1>
                    Masuk untuk
                    <br />
                    <em>melanjutkan.</em>
                </h1>

                <p className="page-description">
                    Masuk ke akun untuk mengelola profil dan kata sandi.
                </p>

                <Link
                    className="button"
                    href="/masuk?next=/akun"
                >
                    Masuk ke akun
                </Link>
            </section>
        );
    }

    const profileErrors = result.section === 'profile'
        ? result.fields
        : {};

    const passwordErrors = result.section === 'password'
        ? result.fields
        : {};

    return (
        <section className="page wrap">
            <p className="overline">Akun saya</p>
            <h1>Profil &amp; keamanan</h1>

            <p className="page-description">
                Perbarui kontak untuk kunjunganmu dan jaga akses akun.
            </p>

            <div className="account-grid">
                <form
                    className="form-surface"
                    onSubmit={(event) => save(event, 'profile')}
                >
                    <h2>Informasi pribadi</h2>

                    {feedback('profile')}

                    <FormField
                        name="name"
                        label="Nama lengkap"
                        value={profile.name}
                        onChange={changeProfile}
                        errors={profileErrors}
                        autoComplete="name"
                        maxLength={255}
                        disabled={Boolean(busy)}
                    />

                    <FormField
                        name="email"
                        label="Email"
                        type="email"
                        value={profile.email}
                        onChange={changeProfile}
                        errors={profileErrors}
                        autoComplete="email"
                        maxLength={255}
                        disabled={Boolean(busy)}
                    />

                    <FormField
                        name="phone"
                        label="Nomor telepon"
                        type="tel"
                        value={profile.phone}
                        onChange={changeProfile}
                        errors={profileErrors}
                        autoComplete="tel"
                        maxLength={25}
                        disabled={Boolean(busy)}
                    />

                    <button
                        type="submit"
                        className="button"
                        disabled={Boolean(busy)}
                    >
                        {busy === 'profile'
                            ? 'Menyimpan…'
                            : 'Simpan profil'}
                    </button>
                </form>

                <form
                    className="form-surface"
                    onSubmit={(event) => save(event, 'password')}
                >
                    <h2>Ubah kata sandi</h2>

                    {feedback('password')}

                    <FormField
                        name="current_password"
                        label="Kata sandi saat ini"
                        type={show ? 'text' : 'password'}
                        value={password.current_password}
                        onChange={changePassword}
                        errors={passwordErrors}
                        autoComplete="current-password"
                        maxLength={128}
                        disabled={Boolean(busy)}
                    />

                    <FormField
                        name="password"
                        label="Kata sandi baru"
                        type={show ? 'text' : 'password'}
                        value={password.password}
                        onChange={changePassword}
                        errors={passwordErrors}
                        autoComplete="new-password"
                        minLength={8}
                        maxLength={128}
                        disabled={Boolean(busy)}
                    />

                    <FormField
                        name="password_confirmation"
                        label="Ulangi kata sandi baru"
                        type={show ? 'text' : 'password'}
                        value={password.password_confirmation}
                        onChange={changePassword}
                        errors={passwordErrors}
                        autoComplete="new-password"
                        minLength={8}
                        maxLength={128}
                        disabled={Boolean(busy)}
                    />

                    <label className="checkbox-label">
                        <input
                            type="checkbox"
                            checked={show}
                            disabled={Boolean(busy)}
                            onChange={(event) => {
                                setShow(event.target.checked);
                            }}
                        />
                        Tampilkan kata sandi
                    </label>

                    <button
                        type="submit"
                        className="button button-outline"
                        disabled={Boolean(busy)}
                    >
                        {busy === 'password'
                            ? 'Menyimpan…'
                            : 'Simpan kata sandi'}
                    </button>
                </form>
            </div>
        </section>
    );
}