export const HALAMAN = [
    // Beranda publik - dibuka tanpa akun.
    { nama: 'beranda', jalur: '/' },
    { nama: 'masuk', jalur: '/masuk' },
    { nama: 'daftar', jalur: '/daftar' },
    { nama: 'daftar-selesai', jalur: '/daftar/selesai' },
    { nama: 'kabar', jalur: '/artikel' },
    { nama: 'galeri', jalur: '/galeri' },
    { nama: 'kas', jalur: '/kas', butuhLogin: true },
    { nama: 'ganti-sandi', jalur: '/ganti-sandi', butuhLogin: true },
];

// Sandinya dari .env (baris SANDI_UJI_*), tidak pernah ditulis di sini.
try {
    process.loadEnvFile('.env');
} catch {
    // Tanpa .env, nilainya diambil dari lingkungan yang menjalankan tes.
}

export const AKUN_UJI = { username: 'wargacoba1', sandi: process.env.SANDI_UJI_WARGACOBA1 ?? '' };
export const AKUN_PENDING = { username: 'pendingcoba1', sandi: process.env.SANDI_UJI_PENDINGCOBA1 ?? '' };

/**
 * Dijalankan di dalam browser. Mengumpulkan semua pelanggaran docs/design-tokens.md
 * dalam satu lintasan supaya satu kali jalan menampilkan seluruh masalah.
 */
export function periksaHalaman() {
    const kanvas = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
    const keRgb = (warna) => {
        kanvas.clearRect(0, 0, 1, 1);
        kanvas.fillStyle = warna;
        kanvas.fillRect(0, 0, 1, 1);
        return [...kanvas.getImageData(0, 0, 1, 1).data];
    };

    // Palet dibaca dari @theme, bukan disalin ke sini, supaya tidak pernah berbeda.
    const akar = getComputedStyle(document.documentElement);
    const palet = new Set();
    for (const lembar of document.styleSheets) {
        let teks = '';
        try {
            teks = [...lembar.cssRules].map((r) => r.cssText).join('\n');
        } catch {
            continue;
        }
        for (const [, nama] of teks.matchAll(/(--color-[\w-]+)\s*:/g)) {
            palet.add(keRgb(akar.getPropertyValue(nama)).slice(0, 3).join());
        }
    }

    const terlihat = (el) => {
        const s = getComputedStyle(el);
        const r = el.getBoundingClientRect();
        return s.display !== 'none' && s.visibility !== 'hidden' && s.opacity !== '0' && r.width > 0 && r.height > 0;
    };
    const nama = (el) => `${el.tagName.toLowerCase()} "${(el.textContent || el.id).trim().slice(0, 30)}"`;
    const semua = [...document.querySelectorAll('body, body *')]
        // Panggung pertarungan sengaja lebih lebar dari layar dan dipotong wadahnya.
        .filter((el) => !el.closest('[data-laga]'))
        .filter(terlihat);

    // --- 1. Warna di luar token ---------------------------------------------
    const warnaLiar = new Set();
    for (const el of semua) {
        const s = getComputedStyle(el);
        const dipakai = [s.color, s.backgroundColor];
        if (parseFloat(s.borderTopWidth) > 0) {
            dipakai.push(s.borderTopColor);
        }
        for (const w of dipakai) {
            const [r, g, b, a] = keRgb(w);
            if (a > 0 && !palet.has([r, g, b].join())) {
                warnaLiar.add(`${nama(el)} ${w}`);
            }
        }
    }

    // --- 2 dan 3. Teks di bawah 16px, dan kontras kurang --------------------
    const terang = ([r, g, b]) => {
        const [x, y, z] = [r, g, b].map((v) => {
            const n = v / 255;
            return n <= 0.03928 ? n / 12.92 : ((n + 0.055) / 1.055) ** 2.4;
        });
        return 0.2126 * x + 0.7152 * y + 0.0722 * z;
    };
    const latar = (el) => {
        for (let b = el; b; b = b.parentElement) {
            const w = keRgb(getComputedStyle(b).backgroundColor);
            if (w[3] > 250) {
                return w;
            }
        }
        return [255, 255, 255];
    };
    const terlaluKecil = new Set();
    const kontrasKurang = new Set();
    for (const el of semua) {
        const punyaTeks = [...el.childNodes].some((n) => n.nodeType === 3 && n.data.trim());
        if (!punyaTeks && el.tagName !== 'INPUT') {
            continue;
        }
        const s = getComputedStyle(el);
        if (parseFloat(s.fontSize) < 16) {
            terlaluKecil.add(`${nama(el)} ${s.fontSize}`);
        }
        const a = terang(keRgb(s.color));
        const b = terang(latar(el));
        const nilai = (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
        if (nilai < 4.5) {
            kontrasKurang.add(`${nama(el)} ${nilai.toFixed(1)}`);
        }
    }

    // --- 4. Target sentuh di bawah 48px. Tautan di dalam kalimat dikecualikan.
    const targetKecil = semua
        .filter((el) => el.matches('button, input:not([type="checkbox"]), a') && getComputedStyle(el).display !== 'inline')
        .filter((el) => el.getBoundingClientRect().height < 47.5)
        .map((el) => `${nama(el)} ${el.getBoundingClientRect().height}px`);

    // --- 5. Teks terpotong atau keluar layar ---------------------------------
    const keluarLayar = semua
        .filter((el) => {
            const r = el.getBoundingClientRect();
            return r.left < -1 || r.right > window.innerWidth + 1;
        })
        .map(nama);

    return {
        jumlahToken: palet.size,
        warnaLiar: [...warnaLiar],
        terlaluKecil: [...terlaluKecil],
        kontrasKurang: [...kontrasKurang],
        targetKecil,
        keluarLayar,
        gambarRusak: [...document.images].filter((g) => g.complete && !g.naturalWidth).map((g) => g.src),
        fontTermuat: document.fonts.check('500 17px "Plus Jakarta Sans"') && document.fonts.check('700 36px "Gabarito"'),
        meluber: document.documentElement.scrollWidth > window.innerWidth + 1,
    };
}
