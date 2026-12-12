// Entri halaman admin (P-02): peta + God Mode + simulasi rute.
import { buatPeta } from './peta.js';
import { buatPenggerak } from './animasi.js';

const el = document.getElementById('peta-admin');
if (el) {
    const status = document.getElementById('peta-status');
    const panel = document.getElementById('peta-kurir');
    const pesan = (t) => { if (status) status.textContent = t; };

    const peta = buatPeta(el, {
        urlPeta: el.dataset.urlPeta,
        urlLevel: (id) => el.dataset.urlLevel.replace('__ID__', id),
        intervalMs: 10000,
        onStatus: (ok, err) => pesan(ok ? 'Data diperbarui ' + new Date().toLocaleTimeString('id-ID') : 'Gagal memuat data: ' + err),
        onData: (d) => bangunPanel(d),
    });

    // Admin hanya mensimulasikan (tanpa POST /tiba, karena endpoint itu milik peran kurir).
    const penggerak = buatPenggerak({ peta, kirimTiba: false, kecepatan: 12, onStatus: pesan });

    function bangunPanel(d) {
        if (!panel || penggerak.berjalan) return;
        panel.replaceChildren();
        const nama = new Map(d.kurir.map((k) => [k.id, k.nama]));
        d.rute.forEach((r) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'px-3 py-1 rounded bg-blue-600 text-white text-sm';
            b.textContent = `▶ Simulasi rute ${nama.get(r.kurir_id) ?? 'kurir'} (${r.tugas.length} tugas, ${r.jarak_m} m)`;
            b.addEventListener('click', () => penggerak.mulai(r));
            panel.append(b);
        });
        if (!d.rute.length) panel.textContent = 'Belum ada rute aktif. Tugaskan kurir lewat halaman antrean.';
    }
}
