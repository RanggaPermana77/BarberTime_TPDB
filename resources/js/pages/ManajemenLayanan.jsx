import React, { useEffect, useRef, useState } from 'react';

import { api } from '../api';
import { Busy, Link } from '../components';

function emptyForm() {
    return {
        name: '',
        description: '',
        price: '',
        duration: '30',
        category: 'Potong rambut',
        active: true,
        sample: false,
    };
}

function rupiah(value) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value));
}

export default function ManajemenLayanan({ user }) {
    const [shop, setShop] = useState(null);
    const [services, setServices] = useState([]);

    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [deletingId, setDeletingId] = useState(null);

    const [editingId, setEditingId] = useState(null);
    const [form, setForm] = useState(emptyForm);

    const [error, setError] = useState('');
    const [message, setMessage] = useState('');

    const headingRef = useRef(null);
    const formRef = useRef(null);
    const nameRef = useRef(null);

    const isOwner = user?.role === 'admin';
    const busy = loading || saving || deletingId !== null;

    async function loadServices() {
        setLoading(true);
        setError('');

        try {
            const response = await api('/owner/services');

            if (
                !response.shop ||
                !Array.isArray(response.services)
            ) {
                throw new Error(
                    'Informasi layanan yang diterima belum lengkap.'
                );
            }

            setShop(response.shop);
            setServices(response.services);
        } catch (requestError) {
            setShop(null);

            setError(
                requestError.message ||
                    'Daftar layanan belum berhasil dimuat.'
            );
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => {
        if (user?.role === 'admin') {
            loadServices();
        }
    }, [user?.id, user?.role]);

    function updateField(event) {
        const { name, value, type, checked } = event.target;

        setForm((previous) => ({
            ...previous,
            [name]: type === 'checkbox' ? checked : value,
        }));
    }

    function resetForm() {
        setEditingId(null);
        setForm(emptyForm());
    }

    function showFeedback() {
        headingRef.current?.scrollIntoView({
            behavior: 'smooth',
            block: 'start',
        });
    }

    function editService(service) {
        if (busy) {
            return;
        }

        setEditingId(service.id);

        setForm({
            name: service.name || '',
            description: service.description || '',
            price: String(service.price),
            duration: String(service.duration),
            category: service.category || '',
            active: Boolean(service.active),
            sample: Boolean(service.sample),
        });

        setError('');
        setMessage('');

        formRef.current?.scrollIntoView({
            behavior: 'smooth',
            block: 'start',
        });

        nameRef.current?.focus({
            preventScroll: true,
        });
    }

    async function saveService(event) {
        event.preventDefault();

        if (busy) {
            return;
        }

        const wasEditing = editingId !== null;

        setSaving(true);
        setError('');
        setMessage('');

        try {
            const payload = {
                name: form.name.trim(),
                description: form.description.trim(),
                price: Number(form.price),
                duration: Number(form.duration),
                category: form.category.trim(),
                active: form.active,
                sample: form.sample,
            };

            const response = await api(
                wasEditing
                    ? `/owner/services/${editingId}`
                    : '/owner/services',
                {
                    method: wasEditing ? 'PUT' : 'POST',
                    body: payload,
                }
            );

            const savedService = response.service;

            if (!savedService?.id) {
                throw new Error(
                    'Respons penyimpanan layanan belum lengkap. Muat ulang daftar.'
                );
            }

            setServices((previous) =>
                [
                    savedService,
                    ...previous.filter(
                        (service) => service.id !== savedService.id
                    ),
                ].sort((first, second) => second.id - first.id)
            );

            resetForm();

            setMessage(
                response.message ||
                    (wasEditing
                        ? 'Layanan berhasil diperbarui.'
                        : 'Layanan berhasil ditambahkan.')
            );
        } catch (requestError) {
            setError(
                requestError.message ||
                    'Layanan belum berhasil disimpan.'
            );
        } finally {
            setSaving(false);
            showFeedback();
        }
    }

    async function deleteService(service) {
        if (busy) {
            return;
        }

        const confirmed = window.confirm(
            `Hapus layanan "${service.name}"?\n\n` +
                'Layanan akan dihapus dari daftar. ' +
                'Data riwayat tetap disimpan.'
        );

        if (!confirmed) {
            return;
        }

        setDeletingId(service.id);
        setError('');
        setMessage('');

        try {
            const response = await api(
                `/owner/services/${service.id}`,
                {
                    method: 'DELETE',
                }
            );

            setServices((previous) =>
                previous.filter(
                    (item) => item.id !== service.id
                )
            );

            if (editingId === service.id) {
                resetForm();
            }

            setMessage(
                response.message ||
                    'Layanan berhasil dihapus.'
            );
        } catch (requestError) {
            setError(
                requestError.message ||
                    'Layanan belum berhasil dihapus.'
            );
        } finally {
            setDeletingId(null);
            showFeedback();
        }
    }

    if (!user) {
        return (
            <section className="wrap page ml-page">
                <p className="ml-eyebrow">Area pemilik gerai</p>

                <h1 className="ml-title">
                    Masuk untuk mengelola layanan.
                </h1>

                <p>
                    Gunakan akun pemilik yang terhubung
                    dengan gerai.
                </p>

                <Link href="/masuk">
                    Masuk ke akun
                </Link>
            </section>
        );
    }

    if (!isOwner) {
        return (
            <section className="wrap page ml-page">
                <p className="ml-eyebrow">Akses terbatas</p>

                <h1 className="ml-title">
                    Halaman khusus pengelola gerai.
                </h1>

                <p>
                    Akun pelanggan tidak memiliki akses
                    pengelolaan layanan.
                </p>

                <Link href="/">
                    Kembali ke beranda
                </Link>
            </section>
        );
    }

    return (
        <section className="wrap page ml-page">
            <header
                className="ml-heading"
                ref={headingRef}
            >
                <div>
                    <p className="ml-eyebrow">
                        Area pemilik gerai
                    </p>

                    <h1 className="ml-title">
                        Layanan gerai.
                    </h1>

                    <p className="ml-intro">
                        Kelola layanan, harga, durasi,
                        dan ketersediaan untuk pelanggan.
                    </p>
                </div>

                <div className="ml-navigation">
                    <Link href="/admin/jadwal">
                        Jadwal gerai
                    </Link>

                    <Link href="/langganan">
                        Langganan gerai
                    </Link>

                    <button
                        className="ml-button ml-button-secondary"
                        type="button"
                        disabled={busy}
                        onClick={loadServices}
                    >
                        Muat ulang
                    </button>
                </div>
            </header>

            {message && (
                <div
                    className="ml-feedback ml-feedback-success"
                    role="status"
                >
                    {message}
                </div>
            )}

            {error && (
                <div
                    className="ml-feedback ml-feedback-error"
                    role="alert"
                >
                    {error}
                </div>
            )}

            {loading ? (
                <Busy />
            ) : !shop ? (
                <div className="ml-panel">
                    <h2>Pengelolaan layanan belum tersedia.</h2>

                    <p>
                        Periksa sesi akun dan status paket gerai,
                        kemudian muat ulang halaman.
                    </p>

                    <Link href="/langganan">
                        Periksa langganan gerai
                    </Link>
                </div>
            ) : (
                <>
                    <div className="ml-shop-summary">
                        <span>Gerai yang dikelola</span>
                        <strong>{shop.name}</strong>
                        <span>
                            {services.length} layanan tersimpan
                        </span>
                    </div>

                    <div className="ml-grid">
                        <section
                            className="ml-panel"
                            ref={formRef}
                            aria-labelledby="ml-form-title"
                        >
                            <p className="ml-eyebrow">
                                {editingId !== null
                                    ? 'Perbarui informasi'
                                    : 'Tambahkan pilihan baru'}
                            </p>

                            <h2 id="ml-form-title">
                                {editingId !== null
                                    ? 'Ubah layanan'
                                    : 'Tambah layanan'}
                            </h2>

                            <form onSubmit={saveService}>
                                <fieldset
                                    className="ml-fields"
                                    disabled={busy}
                                >
                                    <div className="ml-field">
                                        <label htmlFor="ml-name">
                                            Nama layanan
                                        </label>

                                        <input
                                            ref={nameRef}
                                            id="ml-name"
                                            name="name"
                                            type="text"
                                            value={form.name}
                                            onChange={updateField}
                                            maxLength={255}
                                            required
                                        />
                                    </div>

                                    <div className="ml-field">
                                        <label htmlFor="ml-description">
                                            Deskripsi
                                        </label>

                                        <textarea
                                            id="ml-description"
                                            name="description"
                                            value={form.description}
                                            onChange={updateField}
                                            maxLength={10000}
                                            rows={4}
                                            required
                                        />
                                    </div>

                                    <div className="ml-form-row">
                                        <div className="ml-field">
                                            <label htmlFor="ml-price">
                                                Harga (Rp)
                                            </label>

                                            <input
                                                id="ml-price"
                                                name="price"
                                                type="number"
                                                value={form.price}
                                                onChange={updateField}
                                                min={0}
                                                max={4294967295}
                                                step={1}
                                                required
                                            />
                                        </div>

                                        <div className="ml-field">
                                            <label htmlFor="ml-duration">
                                                Durasi (menit)
                                            </label>

                                            <input
                                                id="ml-duration"
                                                name="duration"
                                                type="number"
                                                value={form.duration}
                                                onChange={updateField}
                                                min={1}
                                                max={4294967295}
                                                step={1}
                                                required
                                            />
                                        </div>
                                    </div>

                                    <div className="ml-field">
                                        <label htmlFor="ml-category">
                                            Kategori
                                        </label>

                                        <input
                                            id="ml-category"
                                            name="category"
                                            type="text"
                                            value={form.category}
                                            onChange={updateField}
                                            maxLength={255}
                                            required
                                        />
                                    </div>

                                    <label className="ml-checkbox">
                                        <input
                                            name="active"
                                            type="checkbox"
                                            checked={form.active}
                                            onChange={updateField}
                                        />

                                        <span>Layanan aktif</span>
                                    </label>

                                    <p className="ml-help">
                                        Nonaktifkan sementara jika
                                        layanan belum tersedia.
                                    </p>
                                </fieldset>

                                <div className="ml-form-actions">
                                    <button
                                        className="ml-button"
                                        type="submit"
                                        disabled={busy}
                                    >
                                        {saving
                                            ? 'Menyimpan…'
                                            : editingId !== null
                                              ? 'Simpan perubahan'
                                              : 'Tambah layanan'}
                                    </button>

                                    {editingId !== null && (
                                        <button
                                            className="ml-button ml-button-secondary"
                                            type="button"
                                            disabled={busy}
                                            onClick={resetForm}
                                        >
                                            Batal ubah
                                        </button>
                                    )}
                                </div>
                            </form>
                        </section>

                        <section
                            className="ml-panel ml-list-panel"
                            aria-labelledby="ml-list-title"
                        >
                            <p className="ml-eyebrow">
                                Pilihan untuk pelanggan
                            </p>

                            <h2 id="ml-list-title">
                                Daftar layanan
                            </h2>

                            {services.length === 0 ? (
                                <div className="ml-empty">
                                    <h3>Belum ada layanan.</h3>

                                    <p>
                                        Tambahkan layanan pertama
                                        melalui formulir yang tersedia.
                                    </p>
                                </div>
                            ) : (
                                <ul className="ml-list">
                                    {services.map((service) => (
                                        <li
                                            className="ml-service"
                                            key={service.id}
                                        >
                                            <div className="ml-service-top">
                                                <h3>{service.name}</h3>

                                                <span
                                                    className={
                                                        service.active
                                                            ? 'ml-badge ml-badge-active'
                                                            : 'ml-badge ml-badge-inactive'
                                                    }
                                                >
                                                    {service.active
                                                        ? 'Aktif'
                                                        : 'Nonaktif'}
                                                </span>
                                            </div>

                                            <p className="ml-description">
                                                {service.description}
                                            </p>

                                            <dl className="ml-service-details">
                                                <div>
                                                    <dt>Harga</dt>
                                                    <dd>
                                                        {rupiah(service.price)}
                                                    </dd>
                                                </div>

                                                <div>
                                                    <dt>Durasi</dt>
                                                    <dd>
                                                        {service.duration} menit
                                                    </dd>
                                                </div>

                                                <div>
                                                    <dt>Kategori</dt>
                                                    <dd>
                                                        {service.category}
                                                    </dd>
                                                </div>
                                            </dl>

                                            <div className="ml-service-actions">
                                                <button
                                                    className="ml-button ml-button-secondary"
                                                    type="button"
                                                    disabled={busy}
                                                    onClick={() =>
                                                        editService(service)
                                                    }
                                                    aria-label={
                                                        `Ubah layanan ${service.name}`
                                                    }
                                                >
                                                    Ubah
                                                </button>

                                                <button
                                                    className="ml-button ml-button-danger"
                                                    type="button"
                                                    disabled={busy}
                                                    onClick={() =>
                                                        deleteService(service)
                                                    }
                                                    aria-label={
                                                        `Hapus layanan ${service.name}`
                                                    }
                                                >
                                                    {deletingId === service.id
                                                        ? 'Menghapus…'
                                                        : 'Hapus'}
                                                </button>
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            )}

                            <p className="ml-help ml-list-note">
                                Layanan nonaktif tetap terlihat
                                pada daftar pengelola.
                            </p>
                        </section>
                    </div>
                </>
            )}
        </section>
    );
}