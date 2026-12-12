// Helper fetch untuk modul peta. Memakai sesi login + CSRF token Laravel.
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

async function proses(res) {
    if (!res.ok) {
        let pesan = `HTTP ${res.status}`;
        try {
            const j = await res.json();
            pesan = j.message || pesan;
        } catch { /* bukan JSON */ }
        throw new Error(pesan);
    }
    return res.json();
}

export function ambilJson(url) {
    return fetch(url, {
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    }).then(proses);
}

export function kirimJson(url, body = {}) {
    return fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrf(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: JSON.stringify(body),
    }).then(proses);
}
