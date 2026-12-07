import React, { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';

import { api } from './api';
import { Busy, Link, Notice } from './components';
import SiteLayout from './SiteLayout';
import Home from './pages/Home';
import Catalogue from './pages/Catalogue';
import ServiceDetail from './pages/ServiceDetail';

import '../css/app.css';
import '../css/layout.css';
import '../css/home.css';
import '../css/service-detail.css';

function App() {
    const [services, setServices] = useState([]);
    const [meta, setMeta] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    const path = window.location.pathname
        .replace(/^\/b\/[^/]+/, '') || '/';

    async function load() {
        setLoading(true);
        setError('');

        try {
            const [catalogue, settings] = await Promise.all([
                api('/services'),
                api('/meta'),
            ]);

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
        <SiteLayout shopName={meta?.shop?.name}>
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