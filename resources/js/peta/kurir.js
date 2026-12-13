// Entri halaman kurir (P-06): rute aktif + kendaraan bergerak + siklus otomatis (POST /tiba).
import { buatPeta } from './peta.js';
import { buatPenggerak } from './animasi.js';

const el = document.getElementById('peta-kurir');
if (el) {
    const $ = (id) => document.getElementById(id);
    const status = $('peta-status'), daftar = $('kurir-tugas'), log = $('kurir-log');
    const progres = $('kurir-progres'), hasil = $('kurir-hasil');
    const tMulai = $('kurir-mulai'), tHenti = $('kurir-henti'), pilihKec = $('kurir-kecepatan');
    const pesan = (t) => { if (status) status.textContent = t; };
    let total = 0, selesai = 0;

    const peta = buatPeta(el, {
        urlPeta: el.dataset.urlPeta,                 // GET /kurir/api/peta (hanya rute kurir ini)
        intervalMs: 10000,
        onStatus: (ok, err) => { if (!ok) pesan('Gagal memuat data: ' + err); },
        onData: (d) => { tampilTugas(d); aturTombol(); },
    });

    const penggerak = buatPenggerak({
        peta, kirimTiba: true, kecepatan: Number(pilihKec?.value) || 8,
        urlTiba: (id) => el.dataset.urlTiba.replace('__ID__', id),
        onStatus: (t) => { pesan(t); aturTombol(); },
        onTiba: (t, r) => {
            selesai++;
            if (progres) progres.textContent = `Progres: ${selesai} dari ${total} tugas selesai`;
            daftar?.firstElementChild?.remove();     // tugas yang selesai hilang dari daftar
            if (log) {
                const li = document.createElement('li');
                li.textContent = `✓ ${t.nama} selesai diantar. Sisa tugas: ${r?.sisa_tugas ?? '-'}`;
                log.append(li);
            }
        },
        onSelesai: (h, alasan) => {
            if (!hasil) return;
            hasil.className = 'text-sm font-semibold ' + (h === 'gagal' ? 'text-red-700' : h === 'selesai' ? 'text-green-700' : 'text-gray-700');
            hasil.textContent = h === 'selesai' ? `✓ Semua tugas selesai (${selesai} dari ${total}). Kurir kembali ke depot.`
                : h === 'dihentikan' ? `Pengantaran dihentikan (${selesai} dari ${total} selesai).`
                : `✗ Pengantaran berhenti: ${alasan}`;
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
        if (!r && !hasil?.textContent) pesan('Tidak ada tugas aktif.');
    }

    function aturTombol() {
        if (tMulai) tMulai.disabled = penggerak.berjalan || !ruteSaya();
        if (tHenti) tHenti.disabled = !penggerak.berjalan;
    }

    tMulai?.addEventListener('click', () => {
        const r = ruteSaya();
        if (!r) return;
        total = r.tugas.filter((t) => t.status !== 'selesai').length; selesai = 0;
        if (progres) progres.textContent = `Progres: 0 dari ${total} tugas selesai`;
        if (hasil) hasil.textContent = '';
        log?.replaceChildren();
        penggerak.mulai(r);
        setTimeout(aturTombol, 0);
    });
    tHenti?.addEventListener('click', () => penggerak.hentikan());
    pilihKec?.addEventListener('change', () => penggerak.setKecepatan(pilihKec.value));
}
