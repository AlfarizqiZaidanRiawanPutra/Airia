// Entri halaman admin (P-02): peta + God Mode + simulasi rute.
import { buatPeta } from './peta.js';
import { buatPenggerak } from './animasi.js';
import { pasangRingkasan } from './ringkasan.js';
import { pasangAlat } from './alat.js';

const el = document.getElementById('peta-admin');
if (el) {
    const status = document.getElementById('peta-status');
    const panel = document.getElementById('peta-kurir');
    const pesan = (t) => { if (status) status.textContent = t; };

    // Kartu, tabel permintaan, dan panel kurir: dimuat ulang tiap peta memuat data baru.
    const ringkasan = pasangRingkasan(document.getElementById('halaman-peta')?.dataset.urlRingkasan);
    let tugasSimulasi = [];   // id tugas pada rute yang sedang disimulasikan (untuk menyorot baris tabel)

    const peta = buatPeta(el, {
        urlPeta: el.dataset.urlPeta,
        urlLevel: (id) => el.dataset.urlLevel.replace('__ID__', id),
        intervalMs: 10000,
        onStatus: (ok, err) => pesan(ok ? 'Data diperbarui ' + new Date().toLocaleTimeString('id-ID') : 'Gagal memuat data: ' + err),
        onData: (d) => { bangunPanel(d); ringkasan.muat(); alat.data(d); },
    });

    // Simulasi alat galon (hanya aktif di halaman Perangkat & Simulasi).
    const alat = pasangAlat(peta, (id) => el.dataset.urlLevel.replace('__ID__', id));

    // Admin hanya mensimulasikan (tanpa POST /tiba, karena endpoint itu milik peran kurir).
    const penggerak = buatPenggerak({
        peta, kirimTiba: false, kecepatan: 12, onStatus: pesan,
        onTiba: (t) => {
            tandai(t.id);
            ringkasan.sorot(tugasSimulasi[tugasSimulasi.indexOf(t.id) + 1] ?? null);   // sorot tujuan berikutnya
        },
        onSelesai: () => { tugasSimulasi = []; ringkasan.sorot(null); ringkasan.muat(); },
    });

    // Daftar urutan antar, supaya bisa dicocokkan dengan gerakan di peta.
    const daftar = document.getElementById('urutan-antar');
    function tampilUrutan(rute) {
        daftar.replaceChildren(...rute.tugas.filter((t) => t.status !== 'selesai').map((t) => {
            const li = document.createElement('li');
            li.dataset.id = t.id;
            li.textContent = `${t.nama} (${t.jarak_m} m)`;
            return li;
        }));
    }
    function tandai(id) {
        const li = daftar.querySelector(`[data-id="${id}"]`);
        if (!li) return;
        li.textContent += ' ✓ sudah diantar';
        li.classList.add('text-green-700');
    }

    // Pause menahan kendaraan dan penurunan level sekaligus.
    const tombolJeda = document.getElementById('tombol-jeda');
    let jeda = false, timer = null;
    tombolJeda?.addEventListener('click', () => {
        jeda = !jeda;
        penggerak.jeda(jeda);
        tombolJeda.textContent = jeda ? '▶ Lanjutkan' : '⏸ Pause';
        if (!jeda) { clearTimeout(timer); putaran(false); }
    });

    // Simulasi otomatis: selama aktif, minta server menjalankan satu putaran tiap detik.
    const tombol = document.getElementById('tombol-simulasi');
    const info = document.getElementById('simulasi-status');
    let aktif = false, sibuk = false, putaranKe = 0;

    async function putaran(acakAwal) {
        if (!aktif || jeda || sibuk) return;
        sibuk = true;
        try {
            const res = await fetch(tombol.dataset.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ acak_awal: acakAwal }),
            });
            if (!res.ok) throw new Error((await res.json().catch(() => ({}))).pesan ?? 'HTTP ' + res.status);
            if (putaranKe++ % 3 === 0) await peta.refresh();
        } catch (e) {
            atur(false);
            info.textContent = 'Simulasi berhenti: ' + e.message;
        }
        sibuk = false;
        if (aktif && !jeda) { clearTimeout(timer); timer = setTimeout(() => putaran(false), 1000); }
    }

    function atur(nyala) {
        aktif = nyala;
        clearTimeout(timer);
        tombol.textContent = nyala ? '■ Hentikan simulasi' : '▶ Mulai simulasi otomatis';
        info.textContent = nyala ? 'Simulasi berjalan. Biarkan halaman ini tetap terbuka.' : 'Simulasi berhenti.';
    }

    tombol?.addEventListener('click', () => {
        atur(!aktif);
        if (aktif) { putaranKe = 0; putaran(false); }
    });

    const tombolReset = document.getElementById('tombol-reset');
    tombolReset?.addEventListener('click', async () => {
        if (!confirm('Reset simulasi? Antrean, tugas, riwayat, dan metrik akan dihapus.')) return;
        atur(false);
        tombolReset.disabled = true;
        const res = await fetch(tombolReset.dataset.url, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
        }).catch(() => null);
        if (res?.ok) return window.location.reload();
        tombolReset.disabled = false;
        info.textContent = 'Reset gagal. Coba lagi.';
    });

    function bangunPanel(d) {
        if (!panel || penggerak.berjalan) return;
        panel.replaceChildren();
        const nama = new Map(d.kurir.map((k) => [k.id, k.nama]));
        d.rute.forEach((r) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'px-3 py-1 rounded-full bg-brand-700 text-white text-sm';
            b.textContent = `▶ Simulasi rute ${nama.get(r.kurir_id) ?? 'kurir'} (${r.tugas.length} tugas, ${r.jarak_m} m)`;
            b.addEventListener('click', () => {
                if (penggerak.berjalan) return;
                tampilUrutan(r);
                tugasSimulasi = r.tugas.filter((t) => t.status !== 'selesai').map((t) => t.id);
                ringkasan.sorot(tugasSimulasi[0] ?? null);
                penggerak.mulai(r);
            });
            panel.append(b);
        });
        if (!d.rute.length) panel.textContent = 'Belum ada rute aktif. Tugaskan kurir lewat halaman antrean.';
    }
}
