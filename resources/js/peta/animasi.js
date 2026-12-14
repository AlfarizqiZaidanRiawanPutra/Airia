// Animasi kurir: requestAnimationFrame menginterpolasi posisi sepanjang polyline.
// (Tidak memakai Leaflet.MovingMarker agar tidak bergantung pada kecocokan versi Leaflet.)
import { kirimJson } from './http.js';

/** Jeda singkat yang waktunya tidak berjalan selama animasi di-pause. */
function tunggu(ms, kontrol) {
    return new Promise((selesai) => {
        let sisa = ms;
        const t = setInterval(() => {
            if (!kontrol.dijeda) sisa -= 100;
            if (sisa <= 0 || kontrol.dibatalkan) { clearInterval(t); selesai(); }
        }, 100);
    });
}

/** Geser marker sepanjang daftar [lat,lng] dengan kecepatan tetap (m/detik). */
function geser(L, marker, titik, mps, batal, onRuas) {
    return new Promise((selesai) => {
        if (titik.length < 2) { selesai(); return; }
        const pts = titik.map((p) => L.latLng(p));
        const kum = [0];
        for (let i = 1; i < pts.length; i++) kum.push(kum[i - 1] + pts[i - 1].distanceTo(pts[i]));
        const total = kum[kum.length - 1];
        let seg = 1;
        let lalu = performance.now(), d = 0;

        const frame = (now) => {
            if (batal.dibatalkan) { onRuas([marker.getLatLng()], 0); selesai(); return; }
            if (!batal.dijeda) d += (Math.max(0, now - lalu) / 1000) * mps;
            lalu = now;
            if (d >= total) { marker.setLatLng(pts[pts.length - 1]); selesai(); return; }
            while (seg < kum.length - 1 && kum[seg] < d) seg++;
            const f = (d - kum[seg - 1]) / ((kum[seg] - kum[seg - 1]) || 1);
            const a = pts[seg - 1], b = pts[seg];
            marker.setLatLng([a.lat + (b.lat - a.lat) * f, a.lng + (b.lng - a.lng) * f]);
            requestAnimationFrame(frame);
        };
        marker.setLatLng(pts[0]);
        onRuas(pts, mps);
        requestAnimationFrame(frame);
    });
}

/**
 * buatPenggerak({ peta, kirimTiba, urlTiba, kecepatan, onStatus })
 *  kirimTiba : true  -> kurir sungguhan: POST urlTiba(tugasId) saat tiba, lalu rumah jadi hijau dari server
 *              false -> simulasi (admin): tidak ada POST, hijau hanya lokal sampai simulasi selesai
 * onTiba(tugas, respons)  : dipanggil tiap tiba di rumah (respons = JSON /tiba, atau null saat simulasi)
 * onSelesai(hasil, pesan): hasil = 'selesai' | 'dihentikan' | 'gagal' (pesan = alasan bila gagal)
 * mulai(rute): rute = satu elemen dari data.rute (kurir_id, tugas[], kembali_ke_depot[])
 */
export function buatPenggerak({ peta, kirimTiba = false, urlTiba = null, kecepatan = 12, onStatus = () => {}, onTiba = () => {}, onSelesai = () => {}, onRuas = () => {} }) {
    const { L } = peta;
    let batal = { dibatalkan: false };
    let jalan = false;
    let kec = kecepatan;
    let dijeda = false;

    async function mulai(rute) {
        if (jalan) return;
        const tugas = (rute.tugas ?? []).filter((t) => t.status !== 'selesai');
        if (!tugas.length) { onStatus('Tidak ada tugas aktif.'); return; }

        jalan = true; batal = { dibatalkan: false, dijeda };
        peta.kunciRute(rute.kurir_id);
        const awal = peta.latLng(tugas[0].jalur[0]);
        const ikon = L.marker(awal, {
            icon: L.divIcon({ className: '', html: '<div class="kurir-ikon">🛵</div>', iconSize: [26, 26], iconAnchor: [13, 13] }),
            zIndexOffset: 1000, interactive: false,
        }).addTo(peta.map);

        try {
            for (const t of tugas) {
                onStatus(`Menuju ${t.nama}...`);
                await geser(L, ikon, t.jalur.map(peta.latLng).filter(Boolean), kec, batal, onRuas);
                if (batal.dibatalkan) break;

                onStatus(`Tiba di ${t.nama}.`);
                if (kirimTiba) {
                    const r = await kirimJson(urlTiba(t.id));   // gagal (mis. 409) -> berhenti, lihat catch
                    onStatus(`Tiba di ${t.nama}. Sisa tugas: ${r.sisa_tugas ?? '-'}`);
                    onTiba(t, r);
                    await peta.refresh();                      // warna dari server (level 100 = hijau)
                } else {
                    peta.timpa(t.titik_id, { level: 100, status: 'aman' });
                    onTiba(t, null);
                }
                await tunggu(1200, batal);                     // jeda di rumah supaya perubahan terlihat
            }
            if (!batal.dibatalkan && rute.kembali_ke_depot?.length > 1) {
                onStatus('Kembali ke depot...');
                await geser(L, ikon, rute.kembali_ke_depot.map(peta.latLng).filter(Boolean), kec, batal, onRuas);
            }
            onStatus(batal.dibatalkan ? 'Dihentikan.' : 'Semua tugas selesai.');
            onSelesai(batal.dibatalkan ? 'dihentikan' : 'selesai');
        } catch (e) {
            onStatus('Gagal: ' + e.message);
            onSelesai('gagal', e.message);
        } finally {
            ikon.remove();
            peta.bukaKunci(rute.kurir_id);
            if (!kirimTiba) peta.bersihkanTimpa();
            jalan = false;
            peta.refresh();
        }
    }

    return { mulai, hentikan() { batal.dibatalkan = true; }, setKecepatan(v) { kec = Number(v) || kec; }, jeda(v) { dijeda = v; batal.dijeda = v; }, get berjalan() { return jalan; } };
}
