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

    // Server belum menyimpan posisi GPS kurir, jadi posisinya hanya PERKIRAAN:
    //  - belum diantar : ikon diam di depot (awal rute)
    //  - sedang diantar: ikon bergerak sendiri dari depot ke rumah ini dengan kecepatan tetap (tidak sinkron dengan layar kurir)
    const MPS = 10;   // meter per detik
    const kurangiGerak = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
    let mulaiMs = null, raf = null;

    function hentikanGerak(ulang) {
        if (raf) cancelAnimationFrame(raf);
        raf = null;
        if (ulang) mulaiMs = null;
    }

    /** Semua titik rute dari depot sampai rumah ini (rumah lain di antaranya ikut dilewati). */
    function titikKeRumahku(d) {
        const rute = d.rute?.[0], r = d.rumahku;
        if (!rute || !r) return [];
        const ids = [];
        for (const t of rute.tugas) {
            (t.jalur ?? []).forEach((id) => { if (ids[ids.length - 1] !== id) ids.push(id); });
            if (t.titik_id === r.titik_id) break;
        }
        return ids.map(peta.latLng).filter(Boolean);
    }

    function gerakkan(titik) {
        hentikanGerak(false);
        if (titik.length < 2 || !ikon) return;
        const L = peta.L;
        const pts = titik.map((p) => L.latLng(p));
        const kum = [0];
        for (let i = 1; i < pts.length; i++) kum.push(kum[i - 1] + pts[i - 1].distanceTo(pts[i]));
        const total = kum[kum.length - 1];
        if (mulaiMs === null) mulaiMs = performance.now();

        const frame = (now) => {
            const jarak = ((now - mulaiMs) / 1000) * MPS;
            if (jarak >= total) { ikon.setLatLng(pts[pts.length - 1]); raf = null; return; }   // sudah sampai: diam di rumah
            let i = 1;
            while (i < kum.length - 1 && kum[i] < jarak) i++;
            const f = (jarak - kum[i - 1]) / ((kum[i] - kum[i - 1]) || 1);
            const a = pts[i - 1], b = pts[i];
            ikon.setLatLng([a.lat + (b.lat - a.lat) * f, a.lng + (b.lng - a.lng) * f]);
            raf = requestAnimationFrame(frame);
        };
        raf = requestAnimationFrame(frame);
    }

    function letakKurir(d) {
        const rute = d.rute?.[0];
        const depot = rute ? peta.latLng(rute.titik_ids[0]) : null;
        if (!depot) { hentikanGerak(true); ikon?.remove(); ikon = null; return; }

        if (!ikon) {
            ikon = peta.L.marker(depot, {
                icon: peta.L.divIcon({ className: '', html: '<div class="kurir-ikon">🛵</div>', iconSize: [26, 26], iconAnchor: [13, 13] }),
                zIndexOffset: 1000, interactive: false,
            }).addTo(peta.map).bindTooltip('Perkiraan posisi kurir');
        }

        if (d.rumahku?.status === 'diantar' && !kurangiGerak) {
            gerakkan(titikKeRumahku(d));
        } else {
            hentikanGerak(true);
            ikon.setLatLng(depot);
        }
    }
}
