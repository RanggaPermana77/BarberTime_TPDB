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

import '../css/app.css';
import '../css/layout.css';
import '../css/home.css';
import '../css/service-detail.css';
import '../css/auth.css';
import '../css/account.css';

function App() {
    const [user, setUser] = useState(null);
    const [services, setServices] = useState([]);
    const [meta, setMeta] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [logoutBusy, setLogoutBusy] = useState(false);

    const path = window.location.pathname
        .replace(/^\/b\/[^/]+/, '') || '/';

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
        } catch (exception) {
            setMeta(null);
            setError(exception.message);
        } finally {
            setLoading(false);
        }
    }

    useEffect(() => {
        load();
    }, []);

    function authenticated(currentUser, next = '/') {
        setUser(currentUser);
        window.location.assign(shopHref(next));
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
        } catch (exception) {
            setError(exception.message);
        } finally {
            setLogoutBusy(false);
        }
    }

    let content;

    if (loading) {
        content = (
            <div className="page wrap">
                <Busy />
            </div>
        );
    } else if (!meta) {
        content = (
            <div className="page wrap">
                <Notice retry={load}>
                    {error}
                </Notice>
            </div>
        );
    } else if (path === '/') {
        content = <Home services={services} meta={meta} />;
    } else if (path === '/layanan') {
        content = <Catalogue services={services} />;
    } else if (/^\/layanan\/\d+$/.test(path)) {
        content = (
            <ServiceDetail
                id={path.split('/')[2]}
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
        path === '/lupa-kata-sandi'
        || path === '/kata-sandi-baru'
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
            <section className="page wrap">
                <h1>Halaman tidak ditemukan.</h1>

                <Link className="button" href="/">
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

            {!loading && meta && !meta.shop_active && (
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