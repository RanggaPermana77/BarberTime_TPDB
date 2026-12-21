import React, { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';

import { api, shopHref } from './api';
import { Busy, Link, Notice } from './components';
import SiteLayout from './SiteLayout';

import Home from './pages/Home';
import Catalogue from './pages/Catalogue';
import ServiceDetail from './pages/ServiceDetail';
import AuthPage from './pages/AuthPage';
import Account from './pages/Account';
import Recovery from './pages/Recovery';
import Plans from './pages/Plans';
import ShopRegistration from './pages/ShopRegistration';
import Subscription from './pages/Subscription';
import Dashboard from './pages/Dashboard';
import LaporanTransaksi from './pages/LaporanTransaksi';
import ProfilGerai from './pages/ProfilGerai';
import ManajemenBooking from './pages/ManajemenBooking';
import ManajemenLayanan from './pages/ManajemenLayanan';
import ManajemenJadwal from './pages/ManajemenJadwal';
import BookingPage from './pages/BookingPage';
import BookingHistory from './pages/BookingHistory';

import '../css/app.css';
import '../css/layout.css';
import '../css/home.css';
import '../css/service-detail.css';
import '../css/auth.css';
import '../css/account.css';
import '../css/subscription.css';
import '../css/shop-registration.css';
import '../css/subscription-current.css';
import '../css/dashboard.css';
import '../css/laporan-transaksi.css';
import '../css/profil-gerai.css';
import '../css/manajemen-booking.css';
import '../css/manajemen-layanan.css';
import '../css/manajemen-jadwal.css';
import '../css/booking.css';
import '../css/booking-history.css';

function App() {
    const [user, setUser] = useState(null);
    const [services, setServices] = useState([]);
    const [meta, setMeta] = useState(null);

    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [logoutBusy, setLogoutBusy] = useState(false);

    const path =
        window.location.pathname.replace(/^\/b\/[^/]+/, '') || '/';

    const ownerPages = [
        '/paket',
        '/daftar-gerai',
        '/langganan',
        '/pembayaran-langganan',
        '/admin',
    ];

    const isOwnerPage = ownerPages.some(
        (page) => path === page || path.startsWith(`${page}/`)
    );

    async function load() {
        setLoading(true);
        setError('');

        try {
            const [session, catalogue, settings] = await Promise.all([
                api('/session'),
                api('/services'),
                api('/meta'),
            ]);

            setUser(session.user);
            setServices(catalogue.services);
            setMeta(settings);
        } catch (requestError) {
            setMeta(null);

            setError(
                requestError.message ||
                    'Data belum berhasil dimuat. Silakan coba kembali.'
            );
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => {
        load();
    }, []);

    function authenticated(authenticatedUser, next = '/') {
        setUser(authenticatedUser);
        window.location.assign(shopHref(next));
    }

    function shopUpdated(updatedShop, shopActive) {
        setMeta((previous) => {
            if (
                !previous ||
                previous.shop?.id !== updatedShop.id
            ) {
                return previous;
            }

            return {
                ...previous,
                shop: {
                    ...previous.shop,
                    ...updatedShop,
                },
                shop_active: shopActive,
            };
        });
    }

    async function logout() {
        setLogoutBusy(true);
        setError('');

        try {
            await api('/logout', {
                method: 'POST',
            });

            setUser(null);
            window.location.assign(shopHref('/'));
        } catch (requestError) {
            setError(
                requestError.message ||
                    'Belum berhasil keluar. Silakan coba kembali.'
            );
        } finally {
            setLogoutBusy(false);
        }
    }

    let content;

    if (loading) {
        content = (
            <div className="wrap page">
                <Busy />
            </div>
        );
    } else if (!meta) {
        content = (
            <div className="wrap page">
                <Notice retry={load}>
                    {error || 'Data halaman belum tersedia.'}
                </Notice>
            </div>
        );
    } else if (path === '/') {
        content = (
            <Home
                services={services}
                meta={meta}
            />
        );
    } else if (path === '/paket') {
        content = <Plans user={user} />;
    } else if (path === '/daftar-gerai') {
        content = (
            <ShopRegistration
                user={user}
                onRegistered={setUser}
            />
        );
    } else if (path === '/langganan') {
        content = <Subscription user={user} />;
    } else if (path === '/admin') {
        content = (
            <Dashboard
                key={user?.id || 'guest'}
                user={user}
            />
        );
    } else if (path === '/admin/laporan') {
        content = (
            <LaporanTransaksi
                key={user?.id || 'guest'}
                user={user}
            />
        );
    } else if (path === '/admin/profil-gerai') {
        content = (
            <ProfilGerai
                key={user?.id || 'guest'}
                user={user}
                onShopUpdated={shopUpdated}
            />
        );
    } else if (
        path === '/admin/booking' ||
        /^\/admin\/booking\/\d+$/.test(path)
    ) {
        content = (
            <ManajemenBooking
                key={`${path}-${user?.id || 'guest'}`}
                user={user}
                bookingId={
                    /^\/admin\/booking\/\d+$/.test(path)
                        ? Number(path.split('/')[3])
                        : null
                }
            />
        );
    } else if (path === '/admin/jadwal') {
        content = (
            <ManajemenJadwal
                key={user?.id || 'guest'}
                user={user}
            />
        );
    } else if (path === '/admin/layanan') {
        content = (
            <ManajemenLayanan
                key={user?.id || 'guest'}
                user={user}
            />
        );
    } else if (path === '/riwayat') {
        content = (
            <BookingHistory
                key={user?.id || 'guest'}
                user={user}
            />
        );
    } else if (
        path === '/booking' ||
        /^\/booking\/\d+$/.test(path)
    ) {
        content = (
            <BookingPage
                key={`${meta.shop.id}-${path}-${user?.id || 'guest'}`}
                user={user}
                services={services}
                meta={meta}
                bookingId={
                    /^\/booking\/\d+$/.test(path)
                        ? Number(path.split('/')[2])
                        : null
                }
            />
        );
    } else if (path === '/layanan') {
        content = <Catalogue services={services} />;
    } else if (/^\/layanan\/\d+$/.test(path)) {
        content = (
            <ServiceDetail
                key={path}
                id={Number(path.split('/')[2])}
                services={services}
            />
        );
    } else if (path === '/masuk' || path === '/daftar') {
        content = (
            <AuthPage
                key={path}
                register={path === '/daftar'}
                user={user}
                onAuthenticated={authenticated}
            />
        );
    } else if (path === '/akun') {
        content = (
            <Account
                key={user?.id || 'guest'}
                user={user}
                onUserUpdated={setUser}
            />
        );
    } else if (
        path === '/lupa-kata-sandi' ||
        path === '/kata-sandi-baru'
    ) {
        content = (
            <Recovery
                key={path}
                reset={path === '/kata-sandi-baru'}
                meta={meta}
            />
        );
    } else {
        content = (
            <section className="wrap page">
                <h1>Halaman belum tersedia</h1>

                <p>
                    Halaman yang kamu tuju belum tersedia atau
                    alamatnya tidak ditemukan.
                </p>

                <Link href="/">
                    Kembali ke beranda
                </Link>
            </section>
        );
    }

    return (
        <SiteLayout
            shopName={meta?.shop?.name}
            user={user}
            onLogout={logout}
            logoutBusy={logoutBusy}
        >
            {!loading && meta && error && (
                <div className="wrap">
                    <Notice>{error}</Notice>
                </div>
            )}

            {!loading &&
                meta &&
                !meta.shop_active &&
                !isOwnerPage &&
                path !== '/riwayat' && (
                    <div className="wrap">
                        <Notice>
                            Gerai ini belum menerima booking baru.
                            Silakan hubungi pengelola.
                        </Notice>
                    </div>
                )}

            {content}
        </SiteLayout>
    );
}

createRoot(document.getElementById('root')).render(<App />);