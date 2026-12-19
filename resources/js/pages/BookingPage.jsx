import React, { useEffect, useRef, useState } from 'react';

import { api, rupiah, shopHref } from '../api';
import { Busy, Link } from '../components';

function formatWib(value) {
    const date = new Date(value);

    if (!value || Number.isNaN(date.getTime())) {
        return '—';
    }

    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    }).format(date);
}

function countdown(seconds) {
    const minutes = String(
        Math.floor(seconds / 60)
    ).padStart(2, '0');

    const remainder = String(
        seconds % 60
    ).padStart(2, '0');

    return `${minutes}:${remainder}`;
}

export default function BookingPage({
    user,
    services,
    meta,
    bookingId = null,
}) {
    const activeServices = services.filter(
        (service) => service.active
    );

    const [serviceId, setServiceId] = useState(() => {
        const query = new URLSearchParams(
            window.location.search
        );

        const requested =
            query.get('service_id') || query.get('service');

        const selected = activeServices.find(
            (service) => String(service.id) === requested
        );

        return String(
            selected?.id || activeServices[0]?.id || ''
        );
    });

    const [date, setDate] = useState(meta.today);
    const [slots, setSlots] = useState(null);
    const [slotMessage, setSlotMessage] = useState('');
    const [selectedTime, setSelectedTime] = useState('');

    const [loadingSlots, setLoadingSlots] = useState(false);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState('');

    const [booking, setBooking] = useState(null);
    const [loadingBooking, setLoadingBooking] = useState(
        Boolean(bookingId)
    );

    const [serverExpired, setServerExpired] = useState(false);
    const [serverOffset, setServerOffset] = useState(0);
    const [clock, setClock] = useState(Date.now);

    const slotRequest = useRef(0);
    const feedbackRef = useRef(null);

    const selectedService = activeServices.find(
        (service) => String(service.id) === serviceId
    );

    const shopHeaders = {
        'X-BarberTime-Shop': meta.shop.slug,
    };

    function clearSlots() {
        slotRequest.current += 1;
        setSlots(null);
        setSlotMessage('');
        setSelectedTime('');
        setLoadingSlots(false);
        setError('');
    }

    async function loadSlots(event) {
        event.preventDefault();

        if (!selectedService || saving || loadingSlots) {
            return;
        }

        const requestId = ++slotRequest.current;

        setLoadingSlots(true);
        setError('');
        setSlots(null);
        setSelectedTime('');
        setSlotMessage('');

        try {
            const query = new URLSearchParams({
                service_id: serviceId,
                date,
            });

            const response = await api(`/slots?${query}`, {
                headers: shopHeaders,
            });

            if (!Array.isArray(response.slots)) {
                throw new Error('Informasi slot belum lengkap.');
            }

            if (requestId === slotRequest.current) {
                setSlots(response.slots);
                setSlotMessage(response.message || '');
            }
        } catch (requestError) {
            if (requestId === slotRequest.current) {
                setError(
                    requestError.message ||
                        'Pilihan jam belum berhasil diperoleh.'
                );
            }
        } finally {
            if (requestId === slotRequest.current) {
                setLoadingSlots(false);
            }
        }
    }

    async function createBooking() {
        if (
            saving ||
            loadingSlots ||
            !selectedService ||
            !selectedTime
        ) {
            return;
        }

        setSaving(true);
        setError('');

        try {
            const response = await api('/bookings', {
                method: 'POST',
                headers: shopHeaders,
                body: {
                    service_id: Number(serviceId),
                    date,
                    time: selectedTime,
                },
            });

            if (!response.booking?.id) {
                throw new Error(
                    'Hasil booking belum lengkap. Silakan coba kembali.'
                );
            }

            window.location.assign(
                shopHref(`/booking/${response.booking.id}`)
            );
        } catch (requestError) {
            setError(
                requestError.message ||
                    'Booking belum berhasil dibuat.'
            );

            if (requestError.status === 409) {
                slotRequest.current += 1;
                setSlots(null);
                setSelectedTime('');
                setSlotMessage('');
            }

            feedbackRef.current?.scrollIntoView({
                behavior: 'smooth',
                block: 'start',
            });
        } finally {
            setSaving(false);
        }
    }

    async function loadBooking() {
        setLoadingBooking(true);
        setError('');

        try {
            const response = await api(
                `/bookings/${bookingId}`,
                {
                    headers: shopHeaders,
                }
            );

            if (
                !response.booking?.id ||
                !Array.isArray(response.booking.details)
            ) {
                throw new Error('Informasi booking belum lengkap.');
            }

            const serverTime = Date.parse(
                response.server_time
            );

            if (!Number.isFinite(serverTime)) {
                throw new Error('Informasi waktu server belum valid.');
            }

            setBooking(response.booking);
            setServerExpired(Boolean(response.expired));
            setServerOffset(serverTime - Date.now());
            setClock(Date.now());
        } catch (requestError) {
            setError(
                requestError.message ||
                    'Booking belum berhasil dimuat.'
            );
        } finally {
            setLoadingBooking(false);
        }
    }

    useEffect(() => {
        if (bookingId && user?.role === 'customer') {
            loadBooking();
        }

        return () => {
            slotRequest.current += 1;
        };
    }, [bookingId, user?.id, user?.role]);

    useEffect(() => {
        if (
            !booking ||
            booking.status !== 'pending' ||
            !['unpaid', 'pending'].includes(
                booking.payment_status
            )
        ) {
            return undefined;
        }

        const timer = window.setInterval(() => {
            setClock(Date.now());
        }, 1000);

        return () => window.clearInterval(timer);
    }, [
        booking?.id,
        booking?.status,
        booking?.payment_status,
    ]);

    if (!user) {
        return (
            <section className="wrap page bk-page">
                <p className="bk-eyebrow">Booking layanan</p>

                <h1 className="bk-title">
                    Masuk untuk membuat booking.
                </h1>

                <p>
                    Gunakan akun pelanggan untuk memilih
                    layanan dan jadwal kunjungan.
                </p>

                <Link href="/masuk">Masuk ke akun</Link>
            </section>
        );
    }

    if (user.role !== 'customer') {
        return (
            <section className="wrap page bk-page">
                <h1 className="bk-title">
                    Booking menggunakan akun pelanggan.
                </h1>

                <p>
                    Akun pengelola digunakan untuk mengatur
                    operasional gerai.
                </p>

                <Link href="/admin/layanan">
                    Buka pengelolaan gerai
                </Link>
            </section>
        );
    }

    if (bookingId) {
        const pending = booking?.status === 'pending'
            && ['unpaid', 'pending'].includes(
                booking?.payment_status
            );

        const deadline = Date.parse(booking?.expires_at);

        const remainingSeconds = Number.isFinite(deadline)
            ? Math.max(
                0,
                Math.ceil(
                    (deadline - (clock + serverOffset)) / 1000
                )
            )
            : 0;

        const expired = Boolean(
            pending &&
            (serverExpired || remainingSeconds === 0)
        );

        return (
            <section className="wrap page bk-page">
                <p className="bk-eyebrow">
                    Booking di {meta.shop.name}
                </p>

                <h1 className="bk-title">
                    Informasi booking.
                </h1>

                {error && (
                    <div className="bk-feedback bk-error" role="alert">
                        {error}
                    </div>
                )}

                {loadingBooking ? (
                    <Busy />
                ) : !booking ? (
                    <div className="bk-panel">
                        <p>Informasi booking belum tersedia.</p>

                        <button
                            className="bk-button bk-secondary"
                            type="button"
                            onClick={loadBooking}
                        >
                            Coba kembali
                        </button>
                    </div>
                ) : (
                    <div className="bk-panel">
                        <p className="bk-eyebrow">Kode booking</p>

                        <h2 className="bk-code">
                            {booking.code}
                        </h2>

                        {pending && (
                            <div
                                className={
                                    expired
                                        ? 'bk-feedback bk-error'
                                        : 'bk-feedback bk-success'
                                }
                                role="status"
                            >
                                {expired ? (
                                    <>
                                        Batas pembayaran telah berakhir.
                                        Pilih jadwal kembali untuk
                                        membuat booking baru.
                                    </>
                                ) : (
                                    <>
                                        Slot ditahan sementara.
                                        Sisa waktu pembayaran:{' '}
                                        <strong>
                                            {countdown(remainingSeconds)}
                                        </strong>
                                    </>
                                )}
                            </div>
                        )}

                        <dl className="bk-details">
                            <div>
                                <dt>Jadwal kunjungan</dt>
                                <dd>
                                    {formatWib(booking.starts_at)} WIB
                                </dd>
                            </div>

                            <div>
                                <dt>Selesai pelayanan</dt>
                                <dd>
                                    {formatWib(booking.ends_at)} WIB
                                </dd>
                            </div>

                            <div>
                                <dt>Status booking</dt>
                                <dd>
                                    {expired
                                        ? 'Kedaluwarsa'
                                        : booking.status === 'pending'
                                          ? 'Menunggu pembayaran'
                                          : booking.status}
                                </dd>
                            </div>

                            <div>
                                <dt>Status pembayaran</dt>
                                <dd>
                                    {booking.payment_status === 'paid'
                                        ? 'Lunas'
                                        : 'Belum lunas'}
                                </dd>
                            </div>

                            <div>
                                <dt>Batas pembayaran</dt>
                                <dd>
                                    {formatWib(booking.expires_at)} WIB
                                </dd>
                            </div>

                            <div>
                                <dt>Nomor antrean</dt>
                                <dd>
                                    {booking.queue_number ??
                                        'Belum diterbitkan'}
                                </dd>
                            </div>
                        </dl>

                        <h3>Rincian layanan</h3>

                        <ul className="bk-detail-list">
                            {booking.details.map((detail) => (
                                <li key={detail.id}>
                                    <div>
                                        <strong>
                                            {detail.service_name}
                                        </strong>

                                        <span>
                                            {detail.duration} menit
                                            {' · '}
                                            Jumlah {detail.quantity}
                                        </span>
                                    </div>

                                    <strong>
                                        {rupiah(detail.subtotal)}
                                    </strong>
                                </li>
                            ))}
                        </ul>

                        <div className="bk-total">
                            <span>Total tagihan</span>
                            <strong>{rupiah(booking.total)}</strong>
                        </div>

                        <p className="bk-help">
                            Nomor antrean diterbitkan setelah
                            pembayaran penuh berhasil divalidasi.
                        </p>

                        <div className="bk-actions">
                            <button
                                className="bk-button bk-secondary"
                                type="button"
                                onClick={loadBooking}
                            >
                                Perbarui status
                            </button>

                            <Link href="/booking">
                                Pilih jadwal lain
                            </Link>
                        </div>
                    </div>
                )}
            </section>
        );
    }

    if (!meta.shop_active) {
        return (
            <section className="wrap page bk-page">
                <h1 className="bk-title">
                    Gerai belum menerima booking.
                </h1>

                <p>
                    Silakan hubungi pengelola atau
                    kunjungi kembali nanti.
                </p>

                <Link href="/layanan">Lihat layanan</Link>
            </section>
        );
    }

    return (
        <section className="wrap page bk-page">
            <header ref={feedbackRef}>
                <p className="bk-eyebrow">
                    Booking di {meta.shop.name}
                </p>

                <h1 className="bk-title">
                    Pilih waktu kunjunganmu.
                </h1>

                <p className="bk-intro">
                    Pilih layanan dan tanggal, lalu periksa
                    jam yang tersedia. Seluruh jam menggunakan WIB.
                </p>
            </header>

            {error && (
                <div className="bk-feedback bk-error" role="alert">
                    {error}
                </div>
            )}

            {activeServices.length === 0 ? (
                <div className="bk-panel">
                    <p>Belum ada layanan yang dapat dipesan.</p>
                </div>
            ) : (
                <div className="bk-panel">
                    <form
                        className="bk-search"
                        onSubmit={loadSlots}
                    >
                        <label className="bk-field">
                            <span>Layanan</span>

                            <select
                                value={serviceId}
                                disabled={saving}
                                onChange={(event) => {
                                    setServiceId(event.target.value);
                                    clearSlots();
                                }}
                                required
                            >
                                {activeServices.map((service) => (
                                    <option
                                        key={service.id}
                                        value={service.id}
                                    >
                                        {service.name}
                                        {' — '}
                                        {service.duration} menit
                                    </option>
                                ))}
                            </select>
                        </label>

                        <label className="bk-field">
                            <span>Tanggal kunjungan</span>

                            <input
                                type="date"
                                value={date}
                                min={meta.today}
                                max={meta.latest_date}
                                disabled={saving}
                                onChange={(event) => {
                                    setDate(event.target.value);
                                    clearSlots();
                                }}
                                required
                            />
                        </label>

                        <button
                            className="bk-button bk-secondary"
                            type="submit"
                            disabled={
                                saving ||
                                loadingSlots ||
                                !selectedService
                            }
                        >
                            {loadingSlots
                                ? 'Memeriksa…'
                                : 'Periksa jam'}
                        </button>
                    </form>

                    {selectedService && (
                        <div className="bk-service-summary">
                            <strong>{selectedService.name}</strong>
                            <span>
                                {selectedService.duration} menit
                            </span>
                            <strong>
                                {rupiah(selectedService.price)}
                            </strong>
                        </div>
                    )}

                    {slotMessage && (
                        <p className="bk-feedback bk-neutral" role="status">
                            {slotMessage}
                        </p>
                    )}

                    {slots !== null && slots.length > 0 && (
                        <>
                            <h2>Pilih jam mulai</h2>

                            <div
                                className="bk-slots"
                                role="group"
                                aria-label="Pilihan jam kunjungan"
                            >
                                {slots.map((slot) => (
                                    <button
                                        className={
                                            selectedTime === slot.time
                                                ? 'bk-slot bk-slot-selected'
                                                : 'bk-slot'
                                        }
                                        key={slot.starts_at}
                                        type="button"
                                        disabled={
                                            !slot.available || saving
                                        }
                                        aria-pressed={
                                            selectedTime === slot.time
                                        }
                                        onClick={() => {
                                            setSelectedTime(slot.time);
                                            setError('');
                                        }}
                                    >
                                        <strong>{slot.time}</strong>

                                        <span>
                                            Selesai {slot.ends_time}
                                        </span>

                                        <span>
                                            {slot.available
                                                ? `Sisa ${slot.remaining}`
                                                : 'Penuh'}
                                        </span>
                                    </button>
                                ))}
                            </div>
                        </>
                    )}

                    <div className="bk-booking-summary">
                        <p>
                            Jam dipilih:{' '}
                            <strong>
                                {selectedTime || 'Belum dipilih'}
                            </strong>
                        </p>

                        <p className="bk-help">
                            Setelah booking dibuat, kapasitas ditahan
                            selama 15 menit untuk penyelesaian pembayaran.
                        </p>

                        <button
                            className="bk-button"
                            type="button"
                            disabled={
                                saving ||
                                loadingSlots ||
                                !selectedTime
                            }
                            onClick={createBooking}
                        >
                            {saving
                                ? 'Membuat booking…'
                                : 'Buat booking'}
                        </button>
                    </div>
                </div>
            )}
        </section>
    );
}