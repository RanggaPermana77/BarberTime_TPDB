import React, { useEffect, useState } from 'react';
import { Link } from './components';

export default function SiteLayout({
    children,
    shopName = 'Waktunya tampil rapi.',
    user = null,
    onLogout,
    logoutBusy = false,
}) {
    const [menuOpen, setMenuOpen] = useState(false);

    const path = window.location.pathname
        .replace(/^\/b\/[^/]+/, '') || '/';

    useEffect(() => {
        function closeOnEscape(event) {
            if (event.key === 'Escape') {
                setMenuOpen(false);
            }
        }

        window.addEventListener('keydown', closeOnEscape);

        return () => {
            window.removeEventListener(
                'keydown',
                closeOnEscape
            );
        };
    }, []);

    const isServicePage =
        path === '/layanan' ||
        path.startsWith('/layanan/');

    const isBookingPage =
        path === '/booking' ||
        path.startsWith('/booking/');

    const isAdminPage =
        path === '/admin' ||
        path.startsWith('/admin/');

    const isReportPage = path === '/admin/laporan';
    const isShopProfilePage = path === '/admin/profil-gerai';

    return (
        <>
            <a className="skip-link" href="#main">
                Lewati ke konten
            </a>

            <header className="site-header">
                <div className="wrap header-inner">
                    <Link
                        className="wordmark"
                        href="/"
                        aria-label="Beranda BarberTime"
                    >
                        <span className="brand-name">
                            BarberTime
                        </span>

                        <small>{shopName}</small>
                    </Link>

                    <button
                        type="button"
                        className="mobile-menu"
                        aria-expanded={menuOpen}
                        aria-controls="site-nav"
                        onClick={() => {
                            setMenuOpen((value) => !value);
                        }}
                    >
                        {menuOpen ? 'Tutup' : 'Menu'}

                        <span aria-hidden="true">
                            {menuOpen ? '\u00d7' : '\u2630'}
                        </span>
                    </button>

                    <nav
                        id="site-nav"
                        aria-label="Navigasi utama"
                        className={
                            menuOpen
                                ? 'navigation open'
                                : 'navigation'
                        }
                    >
                        <Link href="/paket">
                            Untuk pemilik barber
                        </Link>

                        <Link
                            href="/layanan"
                            aria-current={
                                isServicePage ? 'page' : undefined
                            }
                        >
                            Layanan
                        </Link>

                        <Link
                            href="/booking"
                            aria-current={
                                isBookingPage ? 'page' : undefined
                            }
                        >
                            Booking
                        </Link>

                        {user?.role === 'customer' && (
                            <Link
                                href="/riwayat"
                                aria-current={
                                    path === '/riwayat'
                                        ? 'page'
                                        : undefined
                                }
                            >
                                Booking saya
                            </Link>
                        )}

                        {user && (
                            <Link
                                href="/akun"
                                aria-current={
                                    path === '/akun'
                                        ? 'page'
                                        : undefined
                                }
                            >
                                Akun
                            </Link>
                        )}

                        {user?.role === 'admin' && (
                            <>
                                <Link
                                    href="/admin"
                                    aria-current={
                                        isAdminPage &&
                                        !isReportPage &&
                                        !isShopProfilePage
                                            ? 'page'
                                            : undefined
                                    }
                                >
                                    Pengelola
                                </Link>

                                <Link
                                    href="/admin/laporan"
                                    aria-current={
                                        isReportPage
                                            ? 'page'
                                            : undefined
                                    }
                                >
                                    Laporan
                                </Link>

                                <Link
                                    href="/admin/profil-gerai"
                                    aria-current={
                                        isShopProfilePage
                                            ? 'page'
                                            : undefined
                                    }
                                >
                                    Profil gerai
                                </Link>
                            </>
                        )}

                        <span
                            className="nav-divider"
                            aria-hidden="true"
                        />

                        {user ? (
                            <button
                                type="button"
                                className="text-button nav-auth"
                                onClick={onLogout}
                                disabled={logoutBusy}
                            >
                                {logoutBusy
                                    ? 'Mengeluarkan...'
                                    : 'Keluar'}
                            </button>
                        ) : (
                            <>
                                <Link
                                    className="nav-auth"
                                    href="/masuk"
                                    aria-current={
                                        path === '/masuk'
                                            ? 'page'
                                            : undefined
                                    }
                                >
                                    Masuk
                                </Link>

                                <Link
                                    className="button button-small"
                                    href="/daftar"
                                >
                                    Buat akun
                                </Link>
                            </>
                        )}
                    </nav>
                </div>
            </header>

            <main id="main" tabIndex={-1}>
                {children}
            </main>

            <footer className="site-footer wrap">
                <div>
                    <Link
                        className="wordmark small"
                        href="/"
                    >
                        BarberTime
                    </Link>

                    <p>Waktu untuk tampil rapi.</p>
                </div>

                <div className="footer-links">
                    <Link href="/privasi">
                        Privasi
                    </Link>

                    <Link href="/ketentuan">
                        Ketentuan booking
                    </Link>

                    <Link
                        href={
                            user?.role === 'admin'
                                ? '/admin'
                                : '/masuk?next=/admin'
                        }
                    >
                        Akses pengelola
                    </Link>
                </div>
            </footer>
        </>
    );
}