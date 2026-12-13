// Modul peta yang bisa dipakai ulang: admin (P-02), kurir (P-06), warga (P-07).
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import '../../css/peta.css';
import { ambilJson, kirimJson } from './http.js';

export const WARNA = {
    aman: '#22c55e', waspada: '#facc15', kritis: '#ef4444',
    depot: '#2563eb', simpang: '#9ca3af', rentan: '#7c3aed', netral: '#cbd5e1',
    jalan: '#64748b', rute: ['#00e5ff', '#ff9100', '#d500f9', '#76ff03'],
};

/** Hijau aman, kuning waspada (<= 30%), merah kritis / dalam antrean / sedang diantar. */
export function warnaRumah(t) {
    if (t.level == null) return WARNA.netral;   // status disembunyikan server (mis. rumah warga lain)
    if (t.status === 'dalam_antrean' || t.status === 'diantar' || t.level <= (t.ambang ?? 10)) return WARNA.kritis;
    if (t.level <= 30) return WARNA.waspada;
    return WARNA.aman;
}

/**
 * buatPeta(elemen, opsi)
 *  urlPeta     : endpoint data peta (wajib)
 *  urlLevel    : (galonId) => url POST level; bila ada, klik rumah membuka popup God Mode
 *  intervalMs  : polling, default 10000
 *  filterTitik : (titik) => boolean, mis. warga hanya melihat rumahnya + depot + simpang
 *  tampilRute  : gambar polyline rute aktif (default true)
 *  labelJarak  : tampilkan label jarak di jalan (default true)
 *  onData      : callback tiap data baru
 */
export function buatPeta(elemen, opsi) {
    const o = { intervalMs: 10000, tampilRute: true, labelJarak: true, filterTitik: null, urlLevel: null, ...opsi };
    // preferCanvas: lingkaran & garis digambar di <canvas>, tidak bergantung pada SVG (aman dari bentrok CSS Tailwind)
    const map = L.map(elemen, { maxZoom: 20, zoomControl: true, preferCanvas: true });
    requestAnimationFrame(() => map.invalidateSize());
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 20, maxNativeZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    const lapisJalan = L.layerGroup().addTo(map);
    const lapisLabel = L.layerGroup();       // jarak >= 10 m: tampil mulai zoom 18
    const lapisLabelKecil = L.layerGroup();  // jarak < 10 m: tampil hanya di zoom terdekat (20)
    const lapisRute = L.layerGroup().addTo(map);
    const marker = new Map();   // titikId -> circleMarker
    const cincin = new Map();   // titikId -> cincin ungu (rumah rentan)
    const titik = new Map();    // titikId -> data terbaru
    const timpa = new Map();    // titikId -> tambalan lokal (dipakai simulasi)
    const garisRute = new Map(); // kurirId -> polyline
    const terkunci = new Set(); // kurirId yang sedang dianimasikan: rutenya tidak digambar ulang dari server
    let sorotan = null, jumlahJalur = -1, data = null, sudahFit = false, timer = null;

    const efektif = (t) => (timpa.has(t.id) ? { ...t, ...timpa.get(t.id) } : t);
    const ll = (id) => { const t = titik.get(id); return t ? [t.lat, t.lng] : null; };

    // ---------- popup God Mode ----------
    function popupGalon(t) {
        const kotak = document.createElement('div');
        kotak.className = 'popup-galon';
        const judul = document.createElement('b'); judul.textContent = t.nama;
        const info = document.createElement('div');
        const slider = document.createElement('input');
        Object.assign(slider, { type: 'range', min: 0, max: 100, step: 1, value: t.level ?? 0 });
        const tombol = document.createElement('button'); tombol.textContent = 'Terapkan level';
        const pesan = document.createElement('div'); pesan.className = 'pesan';
        const teks = () => { info.textContent = `Level: ${slider.value}% | Status: ${titik.get(t.id)?.status ?? '-'}`; };
        slider.addEventListener('input', teks); teks();

        tombol.addEventListener('click', async () => {
            tombol.disabled = true; pesan.textContent = 'Menyimpan...'; pesan.style.color = '#334155';
            try {
                const r = await kirimJson(o.urlLevel(t.galon_id), { level: Number(slider.value) });
                const baru = { ...titik.get(t.id), level: r.level, status: r.status };
                titik.set(t.id, baru);
                warnai(baru);
                teks();
                pesan.textContent = r.permintaan_baru ? 'Tersimpan. Rumah masuk antrean.' : 'Tersimpan.';
                pesan.style.color = '#15803d';
            } catch (e) {
                pesan.textContent = 'Gagal: ' + e.message; pesan.style.color = '#b91c1c';
            } finally { tombol.disabled = false; }
        });
        kotak.append(judul, info, slider, tombol, pesan);
        return kotak;
    }

    // ---------- marker ----------
    function warnai(t) {
        const m = marker.get(t.id);
        if (m && t.tipe === 'rumah') m.setStyle({ fillColor: warnaRumah(efektif(t)) });
    }

    function buatMarker(t) {
        let m;
        if (t.tipe === 'depot') {
            m = L.circleMarker([t.lat, t.lng], { radius: 10, color: '#fff', weight: 2, fillColor: WARNA.depot, fillOpacity: 1 });
            m.bindTooltip('Depot Galon');
        } else if (t.tipe === 'junction') {
            m = L.circleMarker([t.lat, t.lng], { radius: 4, color: '#fff', weight: 1, fillColor: WARNA.simpang, fillOpacity: 1 });
        } else {
            m = L.circleMarker([t.lat, t.lng], { radius: 8, color: '#fff', weight: 2, fillColor: warnaRumah(efektif(t)), fillOpacity: 1 });
            m.bindTooltip(() => { const d = efektif(titik.get(t.id)); return d.level == null ? d.nama : `${d.nama} (${d.level}%)`; });
            if (o.urlLevel && t.galon_id) m.bindPopup(() => popupGalon(titik.get(t.id)));
            if (t.rentan) {
                cincin.set(t.id, L.circleMarker([t.lat, t.lng], {
                    radius: 14, color: WARNA.rentan, weight: 3, fill: false, interactive: false,
                }).addTo(map));
            }
        }
        m.addTo(map);
        marker.set(t.id, m);
    }

    // ---------- jalan + label jarak ----------
    function gambarJalur(jalur) {
        lapisJalan.clearLayers(); lapisLabel.clearLayers(); lapisLabelKecil.clearLayers();
        jalur.forEach((j) => {
            const a = ll(j.dari), b = ll(j.ke);
            if (!a || !b) return;
            L.polyline([a, b], { color: WARNA.jalan, weight: 3, opacity: 0.85, interactive: false }).addTo(lapisJalan);
            L.marker([(a[0] + b[0]) / 2, (a[1] + b[1]) / 2], {
                interactive: false,
                icon: L.divIcon({ className: 'jarak-label', html: `<span class="jarak-isi">${j.jarak_m} m</span>`, iconSize: [0, 0] }),
            }).addTo(j.jarak_m >= 10 ? lapisLabel : lapisLabelKecil);
        });
        aturLabel();
    }
    // 61 label sekaligus terlalu ramai: tampil hanya saat zoom dekat
    const aturLabel = () => {
        if (!o.labelJarak) return;
        const z = map.getZoom();
        z >= 18 ? lapisLabel.addTo(map) : map.removeLayer(lapisLabel);
        z >= 20 ? lapisLabelKecil.addTo(map) : map.removeLayer(lapisLabelKecil);
    };
    map.on('zoomend', aturLabel);

    // ---------- rute aktif ----------
    function gambarRute(rute) {
        const aktif = new Set();
        (rute ?? []).forEach((r, i) => {
            aktif.add(r.kurir_id);
            if (terkunci.has(r.kurir_id)) return;
            const pts = r.titik_ids.map(ll).filter(Boolean);
            const g = garisRute.get(r.kurir_id);
            if (g) g.setLatLngs(pts);
            else garisRute.set(r.kurir_id, L.polyline(pts, {
                color: WARNA.rute[i % WARNA.rute.length], weight: 5, opacity: 0.95, interactive: false,
            }).addTo(lapisRute));
        });
        garisRute.forEach((g, id) => {
            if (!aktif.has(id) && !terkunci.has(id)) { lapisRute.removeLayer(g); garisRute.delete(id); }
        });
    }

    // ---------- muat data ----------
    function terapkan(d) {
        data = d;
        const dipakai = o.filterTitik ? d.titik.filter(o.filterTitik) : d.titik;
        const idAda = new Set(dipakai.map((t) => t.id));

        // Atur tampilan lebih dulu: semua lapisan (marker, garis) harus ditambahkan ke peta yang SUDAH dimuat.
        if (!sudahFit && dipakai.length) {
            map.invalidateSize();
            map.fitBounds(L.latLngBounds(dipakai.map((t) => [t.lat, t.lng])), { padding: [30, 30], maxZoom: 19 });
            sudahFit = true;
        }

        marker.forEach((m, id) => { if (!idAda.has(id)) { map.removeLayer(m); marker.delete(id); cincin.get(id)?.remove(); cincin.delete(id); } });
        d.titik.forEach((t) => titik.set(t.id, t));           // koordinat tetap diketahui walau difilter

        dipakai.forEach((t) => (marker.has(t.id) ? warnai(t) : buatMarker(t)));

        if (d.jalur.length !== jumlahJalur) { gambarJalur(o.filterTitik ? d.jalur.filter((j) => idAda.has(j.dari) && idAda.has(j.ke)) : d.jalur); jumlahJalur = d.jalur.length; }
        if (o.tampilRute) gambarRute(d.rute);

        o.onData?.(d);
    }

    async function refresh() {
        try { terapkan(await ambilJson(o.urlPeta)); o.onStatus?.(true); }
        catch (e) { o.onStatus?.(false, e.message); }
    }

    function mulaiPolling() {
        refresh();
        timer = setInterval(() => { if (!document.hidden) refresh(); }, o.intervalMs);
    }
    mulaiPolling();

    return {
        map, L, refresh,
        get data() { return data; },
        latLng: ll,
        hentikan() { clearInterval(timer); map.remove(); },
        /** Tambalan lokal (mis. marker jadi hijau saat simulasi) yang tidak ditimpa polling. */
        timpa(id, patch) { timpa.set(id, patch); const t = titik.get(id); if (t) warnai(t); },
        bersihkanTimpa() { timpa.clear(); titik.forEach(warnai); },
        kunciRute(kurirId) { terkunci.add(kurirId); },
        bukaKunci(kurirId) { terkunci.delete(kurirId); },
        lapisRute,
        /** Beri cincin biru pada satu titik (mis. rumah milik warga yang login). */
        sorot(id) {
            if (sorotan?.id === id) return;
            sorotan?.cincin.remove(); sorotan = null;
            const p = ll(id);
            if (p) sorotan = { id, cincin: L.circleMarker(p, { radius: 18, color: '#0ea5e9', weight: 4, fill: false, interactive: false }).addTo(map) };
        },
    };
}
