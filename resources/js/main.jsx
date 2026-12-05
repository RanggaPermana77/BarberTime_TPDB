import React from 'react';
import { createRoot } from 'react-dom/client';
import '../css/app.css';

function App() {
    return (
        <main className="mx-auto max-w-3xl px-6 py-16">
            <h1>BarberTime</h1>
            <p className="mt-4">
                Fondasi React, Vite, dan Tailwind berhasil dimuat.
            </p>
        </main>
    );
}

createRoot(document.getElementById('root')).render(<App />);