import React, { useEffect, useState } from 'react';

export default function SiteLayout({
    children,
    shopName = 'Waktunya tampil rapi.',
}) {
    const [menuOpen, setMenuOpen] = useState(false);

    useEffect(() => {
        function closeOnEscape(event) {
            if (event.key === 'Escape') {
                setMenuOpen(false);
            }
        }

        window.addEventListener('keydown', closeOnEscape);

        return () => {
            window.removeEventListener('keydown', closeOnEscape);
        };
    }, []);

    return (
        <>
            <a className="skip-link" href="#main">
                Lewati ke konten
            </a>

            <header className="site-header">
                <div className="wrap header-inner">
                    <a
                        className="wordmark"
                        href="/"
                        aria-label="Beranda BarberTime"
                    >
                        <span className="brand-name">BarberTime</span>
                        <small>{shopName}</small>
                    </a>

                    <button
                        type="button"
                        className="mobile-menu"
                        aria-expanded={menuOpen}
                        aria-controls="site-nav"
                        onClick={() => setMenuOpen(!menuOpen)}
                    >
                        {menuOpen ? 'Tutup' : 'Menu'}
                        <span aria-hidden="true">
                            {menuOpen ? '×' : '☰'}
                        </span>
                    </button>

                    <nav
                        id="site-nav"
                        aria-label="Navigasi utama"
                        className={
                            menuOpen ? 'navigation open' : 'navigation'
                        }
                    >
                        <a href="/paket">Untuk pemilik barber</a>
                        <a href="/layanan">Layanan</a>
                        <a href="/booking">Booking</a>

                        <span className="nav-divider" />

                        <a className="nav-auth" href="/masuk">
                            Masuk
                        </a>

                        <a
                            className="button button-small"
                            href="/daftar"
                        >
                            Buat akun
                        </a>
                    </nav>
                </div>
            </header>

            <main id="main" tabIndex={-1}>
                {children}
            </main>

            <footer className="site-footer wrap">
                <div>
                    <a className="wordmark small" href="/">
                        BarberTime
                    </a>
                    <p>Waktu untuk tampil rapi.</p>
                </div>

                <div className="footer-links">
                    <a href="/privasi">Privasi</a>
                    <a href="/ketentuan">Ketentuan booking</a>
                    <a href="/masuk?next=/admin">
                        Akses pengelola
                    </a>
                </div>
            </footer>
        </>
    );
}