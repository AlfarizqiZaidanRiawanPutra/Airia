// Entri halaman warga (P-07): rumah sendiri + rute & posisi (perkiraan) kurir yang menuju rumah ini.
import { buatPeta } from './peta.js';

const el = document.getElementById('peta-warga');
if (el) {
    const info = document.getElementById('warga-info');
    const status = document.getElementById('peta-status');
    const LABEL = { aman: 'Aman', dalam_antrean: 'Dalam antrean', diantar: 'Sedang diantar' };
    let ikon = null, pernahAntre = false, sudahDiantar = false;

    const peta = buatPeta(el, {
        urlPeta: el.dataset.urlPeta,                 // GET /warga/api/peta
        intervalMs: 10000,
        labelJarak: false,                           // peta warga dibuat lebih bersih
        onStatus: (ok, err) => { if (!ok && status) status.textContent = 'Gagal memuat data: ' + err; },
        onData: (d) => {
            const r = d.rumahku;
            if (r) {
                peta.timpa(r.titik_id, { level: r.level, status: r.status, ambang: r.ambang });
                peta.sorot(r.titik_id);
                tulisInfo(r);
            }
            letakKurir(d);
            if (status) status.textContent = 'Data diperbarui ' + new Date().toLocaleTimeString('id-ID');
        },
    });

    function tulisInfo(r) {
        if (!info) return;
        if (r.status !== 'aman') pernahAntre = true;
        else if (pernahAntre) sudahDiantar = true;       // tadi antre/diantar, sekarang aman = sudah diantar
        const baris = [`Level galon rumah Anda: ${r.level}% (${LABEL[r.status] ?? r.status})`];
        if (sudahDiantar) baris.push('✓ Galon rumah Anda sudah diantar.');
        if (r.antar) {
            baris.push(`Kurir ${r.antar.kurir} sedang mengantar. Rumah Anda urutan ke-${r.antar.urutan_ke} dari ${r.antar.dari_total}; ${r.antar.sisa_sebelum_rumahmu} rumah lagi sebelum rumah Anda.`);
        } else {
            baris.push('Belum ada kurir yang menuju rumah Anda.');
        }
        info.replaceChildren(...baris.map((t) => { const p = document.createElement('p'); p.textContent = t; return p; }));
    }

    // Server belum menyimpan posisi GPS kurir, jadi ikon diletakkan di awal rute (depot) sebagai perkiraan.
    function letakKurir(d) {
        const rute = d.rute?.[0];
        const p = rute ? peta.latLng(rute.titik_ids[0]) : null;
        if (!p) { ikon?.remove(); ikon = null; return; }
        if (!ikon) {
            ikon = peta.L.marker(p, {
                icon: peta.L.divIcon({ className: '', html: '<div class="kurir-ikon">🛵</div>', iconSize: [26, 26], iconAnchor: [13, 13] }),
                zIndexOffset: 1000, interactive: false,
            }).addTo(peta.map).bindTooltip('Perkiraan posisi kurir');
        } else ikon.setLatLng(p);
    }
}
