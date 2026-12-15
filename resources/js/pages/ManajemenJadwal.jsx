import React, { useEffect, useRef, useState } from 'react';

import { api } from '../api';
import { Busy, Link } from '../components';

const DAYS = [
    'Senin',
    'Selasa',
    'Rabu',
    'Kamis',
    'Jumat',
    'Sabtu',
    'Minggu',
];

function normalizeSchedules(schedules) {
    if (
        !Array.isArray(schedules) ||
        schedules.length !== 7 ||
        new Set(schedules.map((item) => Number(item.weekday))).size !== 7 ||
        schedules.some(
            (item) =>
                !Number.isInteger(Number(item.weekday)) ||
                Number(item.weekday) < 1 ||
                Number(item.weekday) > 7
        )
    ) {
        throw new Error('Data tujuh jadwal belum lengkap.');
    }

    return schedules
        .map((item) => ({
            weekday: Number(item.weekday),
            opens_at: item.opens_at,
            closes_at: item.closes_at,
            capacity: String(item.capacity),
            is_open: Boolean(item.is_open),
        }))
        .sort((first, second) => first.weekday - second.weekday);
}

async function readShopApi(path, slug) {
    const response = await fetch(`/api${path}`, {
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-BarberTime-Shop': slug,
        },
    });

    const data = await response.json();

    if (!response.ok) {
        throw new Error(
            data.message || 'Permintaan belum berhasil diproses.'
        );
    }

    return data;
}

export default function ManajemenJadwal({ user }) {
    const [shop, setShop] = useState(null);
    const [schedules, setSchedules] = useState([]);
    const [savedSchedules, setSavedSchedules] = useState([]);
    const [services, setServices] = useState([]);
    const [dates, setDates] = useState(null);

    const [loading, setLoading] = useState(true);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState('');
    const [message, setMessage] = useState('');

    const [serviceId, setServiceId] = useState('');
    const [date, setDate] = useState('');
    const [preview, setPreview] = useState(null);
    const [previewBusy, setPreviewBusy] = useState(false);
    const [previewError, setPreviewError] = useState('');

    const headingRef = useRef(null);
    const previewRequest = useRef(0);

    const busy = loading || saving;

    const hasChanges =
        JSON.stringify(schedules) !== JSON.stringify(savedSchedules);

    function clearPreview() {
        previewRequest.current += 1;
        setPreview(null);
        setPreviewError('');
        setPreviewBusy(false);
    }

    async function load() {
        setLoading(true);
        setError('');
        setMessage('');
        clearPreview();

        try {
            const [scheduleData, serviceData] = await Promise.all([
                api('/owner/schedules'),
                api('/owner/services'),
            ]);

            if (
                !scheduleData.shop ||
                !Array.isArray(serviceData.services)
            ) {
                throw new Error('Informasi gerai belum lengkap.');
            }

            const normalized = normalizeSchedules(
                scheduleData.schedules
            );

            const settings = await readShopApi(
                '/meta',
                scheduleData.shop.slug
            );

            if (!settings.today || !settings.latest_date) {
                throw new Error('Batas tanggal belum tersedia.');
            }

            const activeServices = serviceData.services.filter(
                (service) => service.active
            );

            setShop(scheduleData.shop);
            setSchedules(normalized);
            setSavedSchedules(normalized.map((item) => ({ ...item })));
            setServices(activeServices);

            setDates({
                today: settings.today,
                latest: settings.latest_date,
            });

            setDate(settings.today);

            setServiceId(
                activeServices.length > 0
                    ? String(activeServices[0].id)
                    : ''
            );
        } catch (requestError) {
            setShop(null);

            setError(
                requestError.message ||
                    'Jadwal belum berhasil dimuat.'
            );
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => {
        if (user?.role === 'admin') {
            load();
        }

        return () => {
            previewRequest.current += 1;
        };
    }, [user?.id, user?.role]);

    function updateSchedule(weekday, field, value) {
        setSchedules((previous) =>
            previous.map((item) =>
                item.weekday === weekday
                    ? { ...item, [field]: value }
                    : item
            )
        );

        setMessage('');
        clearPreview();
    }

    function resetChanges() {
        setSchedules(
            savedSchedules.map((item) => ({ ...item }))
        );

        setError('');
        setMessage('');
        clearPreview();
    }

    async function saveSchedules(event) {
        event.preventDefault();

        if (busy) {
            return;
        }

        setSaving(true);
        setError('');
        setMessage('');
        clearPreview();

        try {
            const response = await api('/owner/schedules', {
                method: 'PUT',
                body: {
                    schedules: schedules.map((item) => ({
                        weekday: item.weekday,
                        opens_at: item.opens_at,
                        closes_at: item.closes_at,
                        capacity: Number(item.capacity),
                        is_open: item.is_open,
                    })),
                },
            });

            const normalized = normalizeSchedules(
                response.schedules
            );

            setSchedules(normalized);
            setSavedSchedules(normalized.map((item) => ({ ...item })));

            setMessage(
                response.message ||
                    'Jadwal operasional berhasil diperbarui.'
            );
        } catch (requestError) {
            setError(
                requestError.message ||
                    'Jadwal belum berhasil disimpan.'
            );
        } finally {
            setSaving(false);

            headingRef.current?.scrollIntoView({
                behavior: 'smooth',
                block: 'start',
            });
        }
    }

    async function previewSlots(event) {
        event.preventDefault();

        if (busy || hasChanges || previewBusy) {
            return;
        }

        const requestId = ++previewRequest.current;

        setPreviewBusy(true);
        setPreviewError('');
        setPreview(null);

        try {
            const query = new URLSearchParams({
                service_id: serviceId,
                date,
            });

            const response = await readShopApi(
                `/slots?${query}`,
                shop.slug
            );

            if (!Array.isArray(response.slots)) {
                throw new Error('Data slot belum lengkap.');
            }

            if (requestId === previewRequest.current) {
                setPreview(response);
            }
        } catch (requestError) {
            if (requestId === previewRequest.current) {
                setPreviewError(
                    requestError.message ||
                        'Slot belum berhasil diperiksa.'
                );
            }
        } finally {
            if (requestId === previewRequest.current) {
                setPreviewBusy(false);
            }
        }
    }

    if (!user) {
        return (
            <section className="wrap page mj-page">
                <h1 className="mj-title">
                    Masuk untuk mengelola jadwal.
                </h1>

                <p>Gunakan akun pemilik gerai.</p>

                <Link href="/masuk">Masuk ke akun</Link>
            </section>
        );
    }

    if (user.role !== 'admin') {
        return (
            <section className="wrap page mj-page">
                <h1 className="mj-title">
                    Halaman khusus pengelola gerai.
                </h1>

                <p>
                    Akun pelanggan tidak memiliki akses
                    pengelolaan jadwal.
                </p>

                <Link href="/">Kembali ke beranda</Link>
            </section>
        );
    }

    return (
        <section className="wrap page mj-page">
            <header className="mj-heading" ref={headingRef}>
                <div>
                    <p className="mj-eyebrow">Area pemilik gerai</p>

                    <h1 className="mj-title">
                        Jadwal operasional.
                    </h1>

                    <p className="mj-intro">
                        Atur hari buka, jam pelayanan,
                        dan kapasitas gerai. Seluruh jam menggunakan WIB.
                    </p>
                </div>

                <nav className="mj-navigation">
                    <Link href="/admin/layanan">Layanan gerai</Link>
                    <Link href="/langganan">Langganan gerai</Link>
                </nav>
            </header>

            {message && (
                <div
                    className="mj-feedback mj-success"
                    role="status"
                >
                    {message}
                </div>
            )}

            {error && (
                <div
                    className="mj-feedback mj-error"
                    role="alert"
                >
                    {error}
                </div>
            )}

            {loading ? (
                <Busy />
            ) : !shop ? (
                <section className="mj-panel">
                    <h2>Pengelolaan jadwal belum tersedia.</h2>

                    <p>
                        Periksa akun dan status langganan,
                        kemudian muat ulang halaman.
                    </p>

                    <div className="mj-actions">
                        <button
                            className="mj-button mj-secondary"
                            type="button"
                            onClick={load}
                        >
                            Coba kembali
                        </button>

                        <Link href="/langganan">
                            Periksa langganan
                        </Link>
                    </div>
                </section>
            ) : (
                <>
                    <div className="mj-summary">
                        <span>Gerai yang dikelola</span>
                        <strong>{shop.name}</strong>
                        <span>
                            Kapasitas berlaku untuk seluruh layanan
                            yang berlangsung bersamaan.
                        </span>
                    </div>

                    <section className="mj-panel">
                        <div className="mj-section-heading">
                            <h2>Jadwal mingguan</h2>

                            <span className="mj-help">
                                {hasChanges
                                    ? 'Ada perubahan yang belum disimpan.'
                                    : 'Jadwal sesuai data tersimpan.'}
                            </span>
                        </div>

                        <form onSubmit={saveSchedules}>
                            <div className="mj-week">
                                {schedules.map((schedule) => (
                                    <fieldset
                                        className="mj-day"
                                        key={schedule.weekday}
                                        disabled={busy}
                                    >
                                        <legend>
                                            {DAYS[schedule.weekday - 1]}
                                        </legend>

                                        <label className="mj-checkbox">
                                            <input
                                                type="checkbox"
                                                checked={schedule.is_open}
                                                onChange={(event) =>
                                                    updateSchedule(
                                                        schedule.weekday,
                                                        'is_open',
                                                        event.target.checked
                                                    )
                                                }
                                            />

                                            <span>
                                                {schedule.is_open
                                                    ? 'Buka'
                                                    : 'Tutup'}
                                            </span>
                                        </label>

                                        <div className="mj-day-fields">
                                            {[
                                                {
                                                    key: 'opens_at',
                                                    label: 'Jam buka',
                                                    type: 'time',
                                                },
                                                {
                                                    key: 'closes_at',
                                                    label: 'Jam tutup',
                                                    type: 'time',
                                                },
                                                {
                                                    key: 'capacity',
                                                    label: 'Kapasitas',
                                                    type: 'number',
                                                },
                                            ].map((field) => (
                                                <label
                                                    className="mj-field"
                                                    key={field.key}
                                                >
                                                    <span>{field.label}</span>

                                                    <input
                                                        type={field.type}
                                                        value={schedule[field.key]}
                                                        disabled={!schedule.is_open}
                                                        min={
                                                            field.type === 'number'
                                                                ? 1
                                                                : undefined
                                                        }
                                                        max={
                                                            field.type === 'number'
                                                                ? 255
                                                                : undefined
                                                        }
                                                        step={
                                                            field.type === 'number'
                                                                ? 1
                                                                : 60
                                                        }
                                                        required
                                                        onChange={(event) =>
                                                            updateSchedule(
                                                                schedule.weekday,
                                                                field.key,
                                                                event.target.value
                                                            )
                                                        }
                                                    />
                                                </label>
                                            ))}
                                        </div>
                                    </fieldset>
                                ))}
                            </div>

                            <p className="mj-help">
                                Jam tutup harus setelah jam buka.
                                Kapasitas menunjukkan jumlah pelanggan
                                yang dapat dilayani bersamaan.
                            </p>

                            <div className="mj-actions">
                                <button
                                    className="mj-button"
                                    type="submit"
                                    disabled={busy || !hasChanges}
                                >
                                    {saving
                                        ? 'Menyimpan…'
                                        : 'Simpan jadwal'}
                                </button>

                                <button
                                    className="mj-button mj-secondary"
                                    type="button"
                                    disabled={busy || !hasChanges}
                                    onClick={resetChanges}
                                >
                                    Batalkan perubahan
                                </button>
                            </div>
                        </form>
                    </section>

                    <section className="mj-panel mj-preview">
                        <h2>Pratinjau slot</h2>

                        <p className="mj-help">
                            Pilihan jam mulai berjarak 15 menit.
                            Durasi layanan menentukan waktu selesai.
                        </p>

                        {services.length === 0 ? (
                            <p>
                                Tambahkan atau aktifkan layanan di{' '}
                                <Link href="/admin/layanan">
                                    halaman layanan
                                </Link>{' '}
                                untuk memeriksa slot.
                            </p>
                        ) : (
                            <form
                                className="mj-preview-form"
                                onSubmit={previewSlots}
                            >
                                <label className="mj-field">
                                    <span>Layanan</span>

                                    <select
                                        value={serviceId}
                                        disabled={busy}
                                        onChange={(event) => {
                                            setServiceId(event.target.value);
                                            clearPreview();
                                        }}
                                        required
                                    >
                                        {services.map((service) => (
                                            <option
                                                value={service.id}
                                                key={service.id}
                                            >
                                                {service.name}
                                                {' — '}
                                                {service.duration} menit
                                            </option>
                                        ))}
                                    </select>
                                </label>

                                <label className="mj-field">
                                    <span>Tanggal kunjungan</span>

                                    <input
                                        type="date"
                                        value={date}
                                        min={dates?.today}
                                        max={dates?.latest}
                                        disabled={busy}
                                        onChange={(event) => {
                                            setDate(event.target.value);
                                            clearPreview();
                                        }}
                                        required
                                    />
                                </label>

                                <button
                                    className="mj-button mj-secondary"
                                    type="submit"
                                    disabled={
                                        busy ||
                                        previewBusy ||
                                        hasChanges
                                    }
                                >
                                    {previewBusy
                                        ? 'Memeriksa…'
                                        : 'Periksa slot'}
                                </button>
                            </form>
                        )}

                        {hasChanges && (
                            <p className="mj-help">
                                Simpan perubahan jadwal sebelum
                                memeriksa slot.
                            </p>
                        )}

                        {previewError && (
                            <div
                                className="mj-feedback mj-error"
                                role="alert"
                            >
                                {previewError}
                            </div>
                        )}

                        {preview && (
                            <div
                                className="mj-preview-result"
                                role="status"
                            >
                                <p>
                                    <strong>{preview.date}</strong>
                                    {' · '}
                                    {preview.service.name}
                                    {' · '}
                                    {preview.duration} menit
                                    {' · WIB'}
                                </p>

                                {preview.message && (
                                    <p>{preview.message}</p>
                                )}

                                {preview.slots.length > 0 && (
                                    <ul className="mj-slots">
                                        {preview.slots.map((slot) => (
                                            <li
                                                key={slot.starts_at}
                                                className={
                                                    slot.available
                                                        ? 'mj-slot'
                                                        : 'mj-slot mj-slot-full'
                                                }
                                            >
                                                <strong>
                                                    {slot.time}
                                                    {'–'}
                                                    {slot.ends_time}
                                                </strong>

                                                <span>
                                                    {slot.available
                                                        ? `Sisa ${slot.remaining}`
                                                        : 'Penuh'}
                                                </span>
                                            </li>
                                        ))}
                                    </ul>
                                )}

                                <p className="mj-help">
                                    Pratinjau tidak membuat booking.
                                    Ketersediaan dapat berubah sebelum
                                    booking disimpan.
                                </p>
                            </div>
                        )}
                    </section>
                </>
            )}
        </section>
    );
}