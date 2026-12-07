import React, { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';

import { api } from './api';
import { Busy, Notice } from './components';
import SiteLayout from './SiteLayout';
import Home from './pages/Home';

import '../css/app.css';
import '../css/layout.css';
import '../css/home.css';

function App() {
    const [services, setServices] = useState([]);
    const [meta, setMeta] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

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
    } else {
        content = (
            <>
                {!meta.shop_active && (
                    <div className="wrap">
                        <Notice>
                            Gerai ini belum menerima booking baru.
                            Silakan hubungi pengelola.
                        </Notice>
                    </div>
                )}

                <Home services={services} meta={meta} />
            </>
        );
    }

    return (
        <SiteLayout shopName={meta?.shop?.name}>
            {content}
        </SiteLayout>
    );
}

createRoot(document.getElementById('root')).render(<App />);