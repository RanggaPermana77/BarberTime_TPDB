let csrf = document.querySelector(
    'meta[name="csrf-token"]'
)?.content ?? '';

export async function api(path, options = {}) {
    const shop = window.location.pathname.match(/^\/b\/([^/]+)/);

    const response = await fetch(`/api${path}`, {
        ...options,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf,
            ...(shop
                ? { 'X-BarberTime-Shop': decodeURIComponent(shop[1]) }
                : {}),
            ...options.headers,
        },
        body:
            options.body === undefined
                ? undefined
                : JSON.stringify(options.body),
    });

    let data;

    try {
        data = await response.json();
    } catch {
        throw new Error(
            'Respons server bukan JSON. Periksa endpoint API Laravel.'
        );
    }

    if (data.csrf) {
        csrf = data.csrf;
    }

    if (!response.ok) {
        const error = new Error(
            Object.values(data.errors || {}).flat()[0]
                || data.message
                || 'Permintaan belum berhasil. Silakan coba kembali.'
        );

        error.fields = data.errors || {};
        error.status = response.status;

        throw error;
    }

    return data;
}

export const rupiah = (value) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);

export function shopHref(to) {
    const shop = window.location.pathname.match(/^\/b\/([^/]+)/);

    const ownerPages = [
        '/paket',
        '/daftar-gerai',
        '/langganan',
        '/pembayaran-langganan',
        '/admin',
    ];

    if (
        shop
        && to.startsWith('/')
        && !to.startsWith('/b/')
        && !ownerPages.includes(to.split('?')[0])
    ) {
        return `/b/${shop[1]}${to === '/' ? '' : to}`;
    }

    return to;
}