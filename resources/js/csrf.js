/**
 * Pemulihan otomatis dari error 419 (CSRF / sesi kedaluwarsa).
 *
 * Penyebab tersering:
 *  - halaman dibiarkan terbuka lama sehingga sesi berakhir;
 *  - formulir dibuka kembali lewat tombol Back (token dari cache browser);
 *  - formulir yang sama dikirim dari beberapa tab sekaligus.
 *
 * Modul ini menyegarkan token tanpa memuat ulang halaman, memperbarui seluruh
 * input `_token`, dan mengulang sekali request `fetch` yang terkena 419.
 */

const TOKEN_URL = '/csrf-token';

const metaTag = () => document.querySelector('meta[name="csrf-token"]');

const updateTokenInputs = (token) => {
    document.querySelectorAll('input[name="_token"]').forEach((input) => {
        input.value = token;
    });
};

const currentToken = () => metaTag()?.getAttribute('content') ?? null;

/**
 * Ambil token CSRF terbaru dari server dan sebarkan ke meta tag + semua form.
 *
 * @returns {Promise<string|null>}
 */
window.refreshCsrfToken = async () => {
    try {
        const response = await fetch(TOKEN_URL, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
            cache: 'no-store',
        });

        if (!response.ok) {
            return null;
        }

        const data = await response.json();
        const token = typeof data?.token === 'string' ? data.token : null;

        if (!token) {
            return null;
        }

        metaTag()?.setAttribute('content', token);
        updateTokenInputs(token);

        return token;
    } catch {
        return null;
    }
};

// Halaman yang dipulihkan dari cache (tombol Back) membawa token lama.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) {
        void window.refreshCsrfToken();
    }
});

// Kirim ulang sekali request fetch yang gagal karena 419.
const nativeFetch = window.fetch.bind(window);

window.fetch = async (input, init = {}) => {
    const response = await nativeFetch(input, init);

    if (response.status !== 419) {
        return response;
    }

    // Body hanya aman dikirim ulang bila berupa string/undefined.
    const reusable = init.body === undefined || typeof init.body === 'string';

    if (!reusable) {
        return response;
    }

    const token = await window.refreshCsrfToken();

    if (!token) {
        return response;
    }

    const headers = new Headers(init.headers ?? {});
    headers.set('X-CSRF-TOKEN', token);
    headers.set('Accept', headers.get('Accept') ?? 'application/json');

    return nativeFetch(input, { ...init, headers });
};

// Sinkronkan token saat tab kembali aktif setelah lama ditinggal.
let lastSync = Date.now();

document.addEventListener('visibilitychange', () => {
    if (document.visibilityState !== 'visible') {
        return;
    }

    // Cukup sekali per 5 menit agar tidak menambah beban server.
    if (Date.now() - lastSync < 5 * 60 * 1000) {
        return;
    }

    lastSync = Date.now();
    void window.refreshCsrfToken();
});

export { currentToken };
