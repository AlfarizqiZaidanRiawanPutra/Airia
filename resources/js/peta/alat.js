// Simulasi alat galon pintar (galon di atas timbangan, kotak kontrol ESP32 + HX711, OLED, LED, buzzer, WiFi ke web).
// Bukan alat sungguhan: tampilannya MEMBACA data galon dari server (sama dengan peta), dan slider memakai endpoint God Mode.
// Dipanggil dari admin.js setiap peta memuat data baru.
import { kirimJson } from './http.js';

const WARNA = { aman: '#4AA8CF', waspada: '#CA8A04', kritis: '#E4683F' };
const LABEL_STATUS = { aman: 'aman', dalam_antrean: 'dalam antrean', diantar: 'sedang diantar' };

export function pasangAlat(peta, urlLevel) {
    const $ = (id) => document.getElementById(id);
    if (!$('alat-rumah')) return { data() {} };   // halaman ini tidak memuat alat

    const pilih = $('alat-rumah');
    const slider = $('alat-slider');
    const rumah = new Map();     // id titik -> data titik (hanya rumah yang punya galon)
    let terpilih = null;         // id titik yang sedang ditampilkan
    let sebelum = null;          // keadaan terakhir rumah terpilih, untuk mendeteksi perubahan
    let menyeret = false;
    let semuaTitik = [];
    let ac = null;
    const kurangiGerak = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;

    function catat(teks) {
        const log = $('alat-log');
        if (!log) return;
        const li = document.createElement('li');
        li.textContent = new Date().toLocaleTimeString('id-ID') + '  ' + teks;
        log.prepend(li);
        while (log.children.length > 6) log.lastChild.remove();
    }

    // Bunyi buzzer + gelombang di gambar. Suara hanya bila kotak "Suara buzzer" dicentang.
    function bunyi(kali, ms, jeda) {
        const g = $('alat-gelombang');
        g.setAttribute('opacity', '1');
        setTimeout(() => g.setAttribute('opacity', '0'), kali * (ms + jeda));
        if (!$('alat-suara')?.checked) return;
        try {
            ac = ac || new AudioContext();
            for (let i = 0; i < kali; i++) {
                const o = ac.createOscillator(), vol = ac.createGain(), t = ac.currentTime + (i * (ms + jeda)) / 1000;
                o.frequency.value = 880;
                o.connect(vol); vol.connect(ac.destination);
                vol.gain.value = 0.12;
                o.start(t); o.stop(t + ms / 1000);
            }
        } catch { /* browser menolak audio: abaikan */ }
    }

    // Titik oranye bergerak di jalur WiFi: tanda alat mengirim data ke web.
    function kirimPaket() {
        if (kurangiGerak) return;
        const jalur = $('alat-wifi'), titik = $('alat-paket');
        const panjang = jalur.getTotalLength(), t0 = performance.now();
        titik.setAttribute('opacity', '1');
        (function f(now) {
            const k = Math.min(1, (now - t0) / 900), p = jalur.getPointAtLength(panjang * k);
            titik.setAttribute('cx', p.x); titik.setAttribute('cy', p.y);
            if (k < 1) requestAnimationFrame(f); else titik.setAttribute('opacity', '0');
        })(t0);
    }

    function gambar(t, nilai) {
        const ambang = t.ambang ?? 10;
        const L = Math.round(nilai);
        const tinggi = (250 * L) / 100;
        const air = $('alat-air');
        air.setAttribute('y', 400 - tinggi);
        air.setAttribute('height', tinggi);
        air.setAttribute('fill', L <= ambang ? WARNA.kritis : (L <= 30 ? WARNA.waspada : WARNA.aman));

        $('alat-oled-level').textContent = `Air: ${L}%`;
        $('alat-oled-status').textContent = `Status: ${LABEL_STATUS[t.status] ?? t.status}`;
        $('alat-oled-status').setAttribute('fill', t.status === 'aman' ? '#7FE0B9' : '#FFB59A');

        const merah = t.status !== 'aman';
        $('alat-led-hijau').setAttribute('opacity', merah ? 0.18 : 1);
        $('alat-led-merah').setAttribute('opacity', merah ? 1 : 0.18);

        const antre = semuaTitik.filter((x) => x.status === 'dalam_antrean').length;
        const antar = semuaTitik.filter((x) => x.status === 'diantar').length;
        $('alat-web-1').textContent = `Antrean: ${antre}`;
        $('alat-web-2').textContent = `Diantar: ${antar}`;
        $('alat-web-3').textContent = `Rumah ini: ${merah ? 'merah' : 'hijau'}`;

        if (!menyeret) slider.value = L;
        $('alat-slider-nilai').textContent = `${L}%`;
    }

    function isiPilihan() {
        const baru = [...rumah.values()];
        const kunci = baru.map((t) => t.id).join(',');
        if (pilih.dataset.kunci !== kunci) {
            pilih.dataset.kunci = kunci;
            pilih.replaceChildren(...baru.map((t) => {
                const o = document.createElement('option');
                o.value = t.id;
                o.textContent = t.nama;
                return o;
            }));
        }
        if (terpilih === null || !rumah.has(terpilih)) {
            // pertama kali: tampilkan rumah yang paling perlu perhatian, kalau ada
            const perhatian = baru.find((t) => t.status !== 'aman') ?? baru[0];
            terpilih = perhatian ? perhatian.id : null;
            sebelum = null;
        }
        if (terpilih !== null) pilih.value = String(terpilih);
    }

    function data(d) {
        semuaTitik = d.titik;
        rumah.clear();
        d.titik.filter((t) => t.tipe === 'rumah' && t.galon_id && t.level !== null).forEach((t) => rumah.set(t.id, t));
        isiPilihan();
        const t = rumah.get(terpilih);
        if (!t) return;

        // Deteksi perubahan, seperti alat sungguhan yang melapor ke web.
        if (sebelum && sebelum.id === t.id) {
            if (sebelum.status !== t.status) {
                if (t.status === 'dalam_antrean') { catat(`Level ${t.level}%: masuk antrean, alat mengirim ke web.`); bunyi(3, 120, 120); }
                else if (t.status === 'diantar') catat('Kurir berangkat mengantar galon.');
                else { catat(`Galon baru terpasang (${t.level}%). Status kembali aman.`); bunyi(1, 600, 0); }
                kirimPaket();
            } else if (sebelum.level !== t.level) {
                kirimPaket();
            }
        } else if (!sebelum) {
            catat(`Menampilkan ${t.nama}. Level ${t.level}%.`);
        }
        sebelum = { id: t.id, status: t.status, level: t.level };
        gambar(t, t.level);
    }

    async function simpanLevel(level) {
        const t = rumah.get(terpilih);
        if (!t) return;
        let berhasil = true;
        try {
            await kirimJson(urlLevel(t.galon_id), { level: Number(level) });
        } catch (e) {
            berhasil = false;
            catat('Gagal mengubah level: ' + e.message);
        }
        menyeret = false;
        await peta.refresh();   // memicu data(): perubahan status dicatat dari sana
        return berhasil;
    }

    // Kuras perlahan: turun sedikit demi sedikit sampai 0% atau dihentikan.
    const LANGKAH = 6;       // persen tiap langkah
    const JEDA_MS = 400;     // jeda antar langkah
    const tombolKuras = $('alat-kuras');
    let sesi = 0, menguras = false;

    function hentikanKuras() {
        menguras = false;
        sesi++;
        if (tombolKuras) tombolKuras.textContent = '💧 Kuras perlahan';
    }

    async function kuras(sesiIni) {
        const t = rumah.get(terpilih);
        if (sesiIni !== sesi) return;
        if (!t || t.level <= 0) { hentikanKuras(); return; }
        const berhasil = await simpanLevel(Math.max(0, t.level - LANGKAH));
        if (sesiIni !== sesi) return;
        if (!berhasil) { hentikanKuras(); return; }
        setTimeout(() => kuras(sesiIni), JEDA_MS);
    }

    tombolKuras?.addEventListener('click', () => {
        if (menguras) { hentikanKuras(); return; }
        menguras = true;
        tombolKuras.textContent = '■ Berhenti menguras';
        kuras(++sesi);
    });

    pilih.addEventListener('change', () => {
        hentikanKuras();
        terpilih = Number(pilih.value);
        sebelum = null;
        const t = rumah.get(terpilih);
        if (t) { menyeret = false; gambar(t, t.level); sebelum = { id: t.id, status: t.status, level: t.level }; }
    });

    // Geser slider: tampilan galon ikut berubah langsung. Levelnya baru dikirim ke server saat slider dilepas.
    slider.addEventListener('input', () => {
        const t = rumah.get(terpilih);
        if (!t) return;
        hentikanKuras();
        menyeret = true;
        gambar(t, Number(slider.value));
    });
    slider.addEventListener('change', () => simpanLevel(slider.value));

    $('alat-b8')?.addEventListener('click', () => { hentikanKuras(); simpanLevel(8); });
    $('alat-isi')?.addEventListener('click', () => { hentikanKuras(); simpanLevel(100); });

    return { data };
}
