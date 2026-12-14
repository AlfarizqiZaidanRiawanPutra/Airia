// Entri halaman kurir (P-06): rute aktif + kendaraan bergerak + siklus otomatis (POST /tiba).
// Mode otomatis: begitu ada tugas baru, rute langsung dijalankan; setelah habis, menunggu tugas berikutnya.
import { buatPeta } from './peta.js';
import { buatPenggerak } from './animasi.js';
import { kirimJson } from './http.js';

const el = document.getElementById('peta-kurir');
if (el) {
    const $ = (id) => document.getElementById(id);
    const status = $('peta-status'), daftar = $('kurir-tugas'), log = $('kurir-log');
    const progres = $('kurir-progres'), hasil = $('kurir-hasil'), jumlahSesi = $('kurir-total');
    const tMulai = $('kurir-mulai'), tHenti = $('kurir-henti'), pilihKec = $('kurir-kecepatan'), otomatis = $('kurir-otomatis');
    const pesan = (t) => { if (status) status.textContent = t; };

    let total = 0, selesai = 0, totalSesi = 0, menunggu = false, berangkat = false;

    // ingat pilihan "Otomatis" walau halaman dimuat ulang (storage bisa gagal, jadi dibungkus try/catch)
    const KUNCI = 'airia.kurir.otomatis';
    const simpan = (v) => { try { localStorage.setItem(KUNCI, v ? '1' : '0'); } catch { /* abaikan */ } };
    const baca = () => { try { return localStorage.getItem(KUNCI) === '1'; } catch { return false; } };
    if (otomatis) otomatis.checked = baca();
    const modeOtomatis = () => !!otomatis?.checked;
    const matikanOtomatis = () => { if (otomatis) otomatis.checked = false; simpan(false); };

    const peta = buatPeta(el, {
        urlPeta: el.dataset.urlPeta,                 // GET /kurir/api/peta (hanya rute kurir ini)
        intervalMs: 10000,
        onStatus: (ok, err) => { if (!ok) pesan('Gagal memuat data: ' + err); },
        onData: (d) => { tampilTugas(d); aturTombol(); cobaOtomatis(); },
    });

    // Cukup kirim sekali per ruas (jalur + kecepatan); halaman warga menghitung posisinya sendiri.
    function laporRuas(titik, mps) {
        kirimJson(el.dataset.urlPosisi, { titik: titik.map((p) => [p.lat, p.lng]), mps })
            .catch(() => { /* ruas berikutnya akan menyusul */ });
    }

    const penggerak = buatPenggerak({
        onRuas: laporRuas,
        peta, kirimTiba: true, kecepatan: Number(pilihKec?.value) || 8,
        urlTiba: (id) => el.dataset.urlTiba.replace('__ID__', id),
        onStatus: (t) => { pesan(t); aturTombol(); },
        onTiba: (t, r) => {
            selesai++; totalSesi++;
            if (progres) progres.textContent = `Progres: ${selesai} dari ${total} tugas selesai`;
            if (jumlahSesi) jumlahSesi.textContent = `Total diantar sejak halaman dibuka: ${totalSesi}`;
            daftar?.firstElementChild?.remove();     // tugas yang selesai hilang dari daftar
            if (log) {
                const li = document.createElement('li');
                li.textContent = `✓ ${t.nama} selesai diantar. Sisa tugas: ${r?.sisa_tugas ?? '-'}`;
                log.append(li);
            }
        },
        onSelesai: (h, alasan) => {
            if (hasil) {
                hasil.className = 'text-sm font-semibold ' + (h === 'gagal' ? 'text-red-700' : h === 'selesai' ? 'text-green-700' : 'text-gray-700');
                hasil.textContent = h === 'selesai' ? `✓ Semua tugas selesai (${selesai} dari ${total}). Kurir kembali ke depot.`
                    : h === 'dihentikan' ? `Pengantaran dihentikan (${selesai} dari ${total} selesai).`
                    : `✗ Pengantaran berhenti: ${alasan}`;
            }
            // Gagal atau dihentikan manual: matikan mode otomatis agar tidak mengulang kegagalan tanpa henti.
            if (h !== 'selesai') matikanOtomatis();
        },
    });

    const ruteSaya = () => peta.data?.rute?.[0] ?? null;

    function tampilTugas(d) {
        if (!daftar || penggerak.berjalan) return;
        const r = d.rute?.[0];
        daftar.replaceChildren();
        (r?.tugas ?? []).forEach((t) => {
            const li = document.createElement('li');
            li.textContent = `${t.nama} (${t.jarak_m} m)`;
            daftar.append(li);
        });
        if (!r) pesan(modeOtomatis() ? 'Mode otomatis aktif: menunggu tugas baru...' : (hasil?.textContent ? 'Menunggu tugas baru.' : 'Tidak ada tugas aktif.'));
    }

    function aturTombol() {
        if (tMulai) tMulai.disabled = penggerak.berjalan || !ruteSaya();
        if (tHenti) tHenti.disabled = !penggerak.berjalan;
    }

    async function mulaiRute() {
        const r = ruteSaya();
        if (!r || penggerak.berjalan || berangkat) return;

        // Catat di server bahwa pengantaran dimulai, supaya halaman warga masuk tahap "Diantar".
        if (r.tugas.some((t) => t.status === 'ditugaskan')) {
            berangkat = true;
            try {
                await kirimJson(el.dataset.urlMulai);
            } catch (e) {
                matikanOtomatis();
                pesan('Gagal memulai antar: ' + e.message);
                return;
            } finally {
                berangkat = false;
            }
        }
        total = r.tugas.filter((t) => t.status !== 'selesai').length; selesai = 0;
        if (!total) return;
        if (progres) progres.textContent = `Progres: 0 dari ${total} tugas selesai`;
        if (hasil) hasil.textContent = '';
        log?.replaceChildren();
        penggerak.mulai(r);
        setTimeout(aturTombol, 0);
    }

    // Mode otomatis: jeda 1,5 dtk lalu ambil data TERBARU dulu (hindari memakai rute basi), baru berangkat.
    function cobaOtomatis() {
        if (!modeOtomatis() || penggerak.berjalan || menunggu || !ruteSaya()) return;
        menunggu = true;
        setTimeout(async () => {
            await peta.refresh();
            menunggu = false;
            if (modeOtomatis() && !penggerak.berjalan && ruteSaya()) mulaiRute();
        }, 1500);
    }

    tMulai?.addEventListener('click', mulaiRute);
    tHenti?.addEventListener('click', () => { matikanOtomatis(); penggerak.hentikan(); });
    pilihKec?.addEventListener('change', () => penggerak.setKecepatan(pilihKec.value));
    otomatis?.addEventListener('change', () => {
        simpan(modeOtomatis());
        if (modeOtomatis()) { pesan('Mode otomatis aktif: menunggu tugas baru...'); cobaOtomatis(); }
        else pesan('Mode otomatis dimatikan.');
    });
    // Tab yang tersembunyi tidak ikut polling; segarkan segera saat tab dibuka lagi.
    document.addEventListener('visibilitychange', () => { if (!document.hidden) peta.refresh(); });
}
