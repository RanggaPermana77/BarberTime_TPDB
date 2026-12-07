import React from 'react';
import { createRoot } from 'react-dom/client';
import SiteLayout from './SiteLayout';
import '../css/app.css';
import '../css/layout.css';

function App() {
    return (
        <SiteLayout>
            <section className="page wrap">
                <h1>BarberTime</h1>
                <p className="page-description">
                    Fondasi React, Vite, dan Tailwind berhasil dimuat.
                </p>
            </section>
        </SiteLayout>
    );
}

createRoot(document.getElementById('root')).render(<App />);