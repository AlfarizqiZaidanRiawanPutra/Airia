// Kartu ringkasan, tabel permintaan, dan panel kurir di tab Peta.
// Dimuat ulang setiap peta memuat data baru (lihat onData di admin.js), jadi angkanya selalu sejalan dengan peta.
// Semua teks dari server dimasukkan lewat textContent (bukan innerHTML), jadi aman dari sisipan HTML.
import { ambilJson } from './http.js';

const SVG_NS = 'http://www.w3.org/2000/svg';

// Status = ikon + warna + satu kata (tidak hanya warna).
const STATUS = {
    menunggu:   { kata: 'Menunggu',   warna: 'bg-status-waspada-bg text-status-waspada-text', ikon: ['M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Z', 'M12 7v5l3 2'] },
    ditugaskan: { kata: 'Ditugaskan', warna: 'bg-status-depot-bg text-status-depot-text',     ikon: ['M5 12h14', 'M13 6l6 6-6 6'] },
    diantar:    { kata: 'Diantar',    warna: 'bg-brand-700 text-white',                       ikon: ['M3 7h11v10H3V7Z', 'M14 10h4l3 3v4h-7'] },
    selesai:    { kata: 'Selesai',    warna: 'bg-status-aman-bg text-status-aman-text',       ikon: ['M5 13l4 4L19 7'] },
};

const STATUS_KURIR = {
    bebas:     { kata: 'Bebas',      warna: 'bg-status-aman-bg text-status-aman-text' },
    siap:      { kata: 'Siap antar', warna: 'bg-status-depot-bg text-status-depot-text' },
    mengantar: { kata: 'Mengantar',  warna: 'bg-brand-700 text-white' },
};

function el(tag, kelas, teks) {
    const e = document.createElement(tag);
    if (kelas) e.className = kelas;
    if (teks !== undefined && teks !== null) e.textContent = teks;
    return e;
}

function ikon(bagian, kelas = 'h-4 w-4') {
    const s = document.createElementNS(SVG_NS, 'svg');
    s.setAttribute('viewBox', '0 0 24 24');
    s.setAttribute('class', kelas);
    s.setAttribute('fill', 'none');
    s.setAttribute('stroke', 'currentColor');
    s.setAttribute('stroke-width', '2.4');
    s.setAttribute('stroke-linecap', 'round');
    s.setAttribute('stroke-linejoin', 'round');
    s.setAttribute('aria-hidden', 'true');
    bagian.forEach((d) => {
        const p = document.createElementNS(SVG_NS, 'path');
        p.setAttribute('d', d);
        s.append(p);
    });
    return s;
}

function chipStatus(kunci) {
    const st = STATUS[kunci] ?? STATUS.menunggu;
    const c = el('span', `inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-bold ${st.warna}`);
    c.append(ikon(st.ikon), document.createTextNode(st.kata));
    return c;
}

/** Perisai kecil + kata, untuk rumah dengan lansia / balita / disabilitas. */
function tandaRentan() {
    const t = el('span', 'inline-flex items-center gap-1 rounded-full bg-status-rentan-bg px-2 py-0.5 text-xs font-bold text-status-rentan-text');
    t.title = 'Rumah rentan (didahulukan)';
    t.append(ikon(['M12 3l7 3v5c0 5-3 8-7 10-4-2-7-5-7-10V6l7-3Z'], 'h-3.5 w-3.5'), document.createTextNode('Rentan'));
    return t;
}

function batangLevel(level, ambang) {
    const kritis = level <= ambang;
    const waspada = !kritis && level <= 30;
    const warna = kritis ? 'bg-status-kritis' : (waspada ? 'bg-status-waspada' : 'bg-status-aman');
    const kotak = el('div', 'flex items-center gap-2');
    kotak.append(el('span', 'w-12 font-bold text-ink', `${level}%`));
    const jalur = el('div', 'h-2.5 w-16 overflow-hidden rounded-full bg-brand-100');
    const isi = el('div', `h-full rounded-full ${warna}`);
    isi.style.width = `${Math.max(0, Math.min(100, level))}%`;
    jalur.append(isi);
    kotak.append(jalur);
    return kotak;
}

/**
 * pasangRingkasan(url) -> { muat(), sorot(tugasId) }
 *  muat()  : ambil data terbaru lalu perbarui kartu, tabel, dan panel kurir
 *  sorot() : tandai satu tugas sebagai "sedang diantar" (dipakai animasi rute di admin.js)
 */
export function pasangRingkasan(url) {
    if (!url) return { muat() {}, sorot() {} };

    const $ = (id) => document.getElementById(id);
    let sibuk = false;
    let ulang = false;
    let sorotId = null;
    let terakhir = null;

    function isiKartu(k) {
        [['kritis', k.kritis], ['waspada', k.waspada], ['aman', k.aman], ['total', k.total]].forEach(([nama, nilai]) => {
            const e = $(`kartu-${nama}`);
            if (e) e.textContent = nilai;
        });
    }

    function isiTabel(baris) {
        const badan = $('isi-permintaan');
        if (!badan) return;

        if (!baris.length) {
            const tr = el('tr');
            const td = el('td', 'py-8 text-center text-muted', 'Belum ada permintaan. Semua galon masih aman.');
            td.colSpan = 6;
            tr.append(td);
            badan.replaceChildren(tr);
            return;
        }

        badan.replaceChildren(...baris.map((r) => {
            const sedang = r.status === 'diantar' || (sorotId !== null && r.tugas_id === sorotId);
            const tr = el('tr', 'border-b border-line last:border-0 ' + (sedang ? 'bg-brand-50 ring-2 ring-inset ring-brand-500' : ''));
            if (sedang) tr.setAttribute('aria-current', 'true');

            tr.append(el('td', 'py-3 pr-3 font-bold text-muted', `#${r.nomor}`));

            const rumah = el('td', 'py-3 pr-3 font-bold text-ink');
            rumah.append(document.createTextNode(r.rumah));
            if (r.rentan) rumah.append(document.createTextNode(' '), tandaRentan());
            tr.append(rumah);

            const level = el('td', 'py-3 pr-3');
            level.append(r.level === null ? el('span', 'text-muted', '-') : batangLevel(r.level, r.ambang));
            tr.append(level);

            const status = el('td', 'py-3 pr-3');
            status.append(chipStatus(sedang && r.status !== 'selesai' ? 'diantar' : r.status));
            tr.append(status);

            tr.append(el('td', 'py-3 pr-3 text-ink', r.kurir ?? '-'));
            tr.append(el('td', 'py-3 text-ink', r.urutan_ke ? `${r.urutan_ke} dari ${r.urutan_dari}` : '-'));
            return tr;
        }));
    }

    function isiKurir(daftar) {
        const wadah = $('panel-kurir');
        if (!wadah) return;

        if (!daftar.length) {
            wadah.replaceChildren(el('p', 'text-base text-muted', 'Belum ada kurir.'));
            return;
        }

        wadah.replaceChildren(...daftar.map((k) => {
            const st = STATUS_KURIR[k.status] ?? STATUS_KURIR.bebas;
            const kartu = el('div', 'rounded-[24px] bg-brand-50 p-4');

            const atas = el('div', 'flex items-center justify-between gap-2');
            atas.append(el('p', 'text-lg font-extrabold text-ink', k.nama), el('span', `rounded-full px-3 py-1 text-sm font-bold ${st.warna}`, st.kata));
            kartu.append(atas);

            if (k.tugas?.length) {
                const daftar = el('ol', 'mt-3 space-y-2');
                k.tugas.forEach((t, i) => {
                    const li = el('li', 'flex items-center gap-2 text-base text-ink');
                    li.append(el('span', 'flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-brand-700 text-sm font-bold text-white', String(i + 1)));
                    li.append(el('span', 'min-w-0 flex-1 truncate font-bold', t.rumah));
                    li.append(chipStatus(t.status));
                    daftar.append(li);
                });
                kartu.append(daftar);
            } else {
                kartu.append(el('p', 'mt-2 text-base text-muted', 'Tidak ada tugas aktif'));
            }

            if (k.total > 0) {
                const persen = Math.round((k.selesai / k.total) * 100);
                const batang = el('div', 'mt-3 h-3 w-full overflow-hidden rounded-full bg-brand-100');
                batang.setAttribute('role', 'progressbar');
                batang.setAttribute('aria-label', `Progres ${k.nama}`);
                batang.setAttribute('aria-valuenow', String(persen));
                batang.setAttribute('aria-valuemin', '0');
                batang.setAttribute('aria-valuemax', '100');
                const isi = el('div', 'h-full rounded-full bg-brand-700');
                isi.style.width = `${persen}%`;
                batang.append(isi);
                kartu.append(batang, el('p', 'mt-1 text-sm font-bold text-muted', `${k.selesai} dari ${k.total} selesai`));
            }
            return kartu;
        }));
    }

    function tampil(d) {
        terakhir = d;
        isiKartu(d.kartu);
        isiTabel(d.permintaan);
        isiKurir(d.kurir);
        const w = $('ringkasan-waktu');
        if (w) w.textContent = 'Diperbarui ' + new Date().toLocaleTimeString('id-ID');
    }

    async function muat() {
        if (sibuk) { ulang = true; return; }   // permintaan yang datang saat sibuk dijalankan sekali lagi setelahnya
        sibuk = true;
        try {
            tampil(await ambilJson(url));
        } catch (e) {
            const w = $('ringkasan-waktu');
            if (w) w.textContent = 'Gagal memuat ringkasan: ' + e.message;
        } finally {
            sibuk = false;
            if (ulang) { ulang = false; muat(); }
        }
    }

    return {
        muat,
        sorot(id) {
            sorotId = id ?? null;
            if (terakhir) isiTabel(terakhir.permintaan);
        },
    };
}
