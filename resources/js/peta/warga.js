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
        intervalMs: 3000,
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

    // Ruas yang sedang ditempuh kurir (GET /warga/api/posisi); posisinya dihitung dari waktu berangkat.
    const urlPosisi = el.dataset.urlPosisi;
    let raf = null, ruasId = null;

    function jalankan(ruas) {
        if (!ikon || ruas.mulai === ruasId) return;
        ruasId = ruas.mulai;
        if (raf) cancelAnimationFrame(raf);

        const pts = ruas.titik.map((p) => peta.L.latLng(Number(p[0]), Number(p[1])));
        const kum = [0];
        for (let i = 1; i < pts.length; i++) kum.push(kum[i - 1] + pts[i - 1].distanceTo(pts[i]));
        const total = kum[kum.length - 1];
        const t0 = performance.now() - ruas.umur * 1000;

        const frame = (now) => {
            const d = ((now - t0) / 1000) * ruas.mps;
            if (pts.length < 2 || d >= total) { ikon.setLatLng(pts[pts.length - 1]); raf = null; return; }
            let i = 1;
            while (i < kum.length - 1 && kum[i] < d) i++;
            const f = (d - kum[i - 1]) / ((kum[i] - kum[i - 1]) || 1);
            const a = pts[i - 1], b = pts[i];
            ikon.setLatLng([a.lat + (b.lat - a.lat) * f, a.lng + (b.lng - a.lng) * f]);
            raf = requestAnimationFrame(frame);
        };
        raf = requestAnimationFrame(frame);
    }

    function letakKurir(d) {
        const rute = d.rute?.[0];
        const depot = rute ? peta.latLng(rute.titik_ids[0]) : null;
        if (!depot) { if (raf) cancelAnimationFrame(raf); ikon?.remove(); ikon = null; ruasId = null; return; }

        if (!ikon) {
            ikon = peta.L.marker(depot, {
                icon: peta.L.divIcon({ className: '', html: '<div class="kurir-ikon">🛵</div>', iconSize: [26, 26], iconAnchor: [13, 13] }),
                zIndexOffset: 1000, interactive: false,
            }).addTo(peta.map).bindTooltip('Posisi kurir');
        }
    }

    // Halaman dashboard warga tidak punya data-url-posisi, jadi tidak ikut meminta.
    async function ambilPosisi() {
        try {
            if (ikon) {
                const res = await fetch(urlPosisi, { headers: { Accept: 'application/json' } });
                const ruas = res.ok ? (await res.json()).ruas : null;
                if (ruas) jalankan(ruas);
            }
        } catch (e) { /* abaikan, coba lagi */ }
        setTimeout(ambilPosisi, 1000);
    }
    if (urlPosisi) ambilPosisi();
}
