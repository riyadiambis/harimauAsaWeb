// Gerak kecil di luar pemandangan beranda. Semuanya Web Animations API pada
// transform dan opacity, jadi dikerjakan kartu grafis dan tidak menggeser isi.
// Halamannya sudah lengkap tanpa berkas ini: yang gagal bergerak tetap terbaca.
const PEGAS = 'cubic-bezier(.3,1.5,.5,1)';
const HALUS = 'cubic-bezier(.2,.8,.2,1)';

const jalankan = (el, kunci, lama, pilihan = {}) => el?.animate(kunci, { duration: lama, easing: PEGAS, fill: 'backwards', ...pilihan });

const muncul = [
    { opacity: 0, transform: 'scale(.6)' },
    { opacity: 1, offset: 0.4 },
    { transform: 'none' },
];

// Sekali saja, begitu tepinya menyentuh layar.
const saatTerlihat = (pilih, kerja) => {
    const pengamat = new IntersectionObserver((masuk) => {
        masuk.filter((m) => m.isIntersecting).forEach((m) => {
            pengamat.unobserve(m.target);
            kerja(m.target);
        });
    });

    document.querySelectorAll(pilih).forEach((el) => pengamat.observe(el));
};

// Lampu lamin dinyalakan dari Januari ke Desember.
const nyalakanLamin = (rumah) => {
    rumah.querySelectorAll('li').forEach((bulan, i) => {
        const jeda = 120 + i * 70;

        bulan.querySelectorAll('[data-lampu]').forEach((lampu) => jalankan(lampu, [{ opacity: 0 }, { opacity: 1 }], 320, { delay: jeda, easing: 'ease-out' }));

        if (bulan.querySelector('[data-lampu]')) {
            jalankan(bulan.querySelector('svg'), [{ transform: 'scale(.82)' }, { transform: 'none' }], 460, { delay: jeda });
        }
    });
};

// Garis turun dari Guru Besar, lalu cabangnya membuka ke bawah.
const bukaBagan = (daftar, tingkat = 0) => {
    [...daftar.children].forEach((li, i) => {
        const jeda = tingkat * 260;
        const cabang = li.querySelector(':scope > ul');

        jalankan(li.firstElementChild, muncul, 420, { delay: jeda + i * 50 });

        if (tingkat > 0) {
            jalankan(li, [{ transform: 'scaleX(0)' }, { transform: 'none' }], 300, { delay: jeda - 120, easing: HALUS, pseudoElement: '::after' });
            jalankan(li, [{ opacity: 0 }, { opacity: 1 }], 200, { delay: jeda - 40, easing: 'linear', pseudoElement: '::before' });
        }

        if (cabang) {
            jalankan(cabang, [{ opacity: 0 }, { opacity: 1 }], 200, { delay: jeda + 140, easing: 'linear', pseudoElement: '::before' });
            bukaBagan(cabang, tingkat + 1);
        }
    });
};

// Percikan lampu saat bukti terkirim atau tagihan lunas.
const percik = (el) => {
    const titik = el.getBoundingClientRect();

    for (let i = 0; i < 12; i++) {
        const bunga = document.createElement('i');
        const arah = (i / 12) * Math.PI * 2;
        const jauh = titik.width * (0.72 + (i % 3) * 0.14);

        bunga.className = 'percik';
        bunga.setAttribute('aria-hidden', 'true');
        el.parentElement.append(bunga);
        bunga.style.left = `${el.offsetLeft + el.offsetWidth / 2}px`;
        bunga.style.top = `${el.offsetTop + el.offsetHeight / 2}px`;

        const gerak = jalankan(bunga, [
            { transform: 'translate(-50%,-50%) scale(1)', opacity: 1 },
            { transform: `translate(calc(-50% + ${Math.cos(arah) * jauh}px),calc(-50% + ${Math.sin(arah) * jauh}px)) scale(.3)`, opacity: 0 },
        ], 900, { delay: 260, easing: HALUS });

        gerak.onfinish = () => bunga.remove();
    }
};

// Angka uang naik dari nol. Tulisan aslinya dikembalikan utuh di akhir.
const hitungNaik = (el) => {
    const asli = el.textContent;
    const tujuan = Number(asli.replace(/\D/g, ''));

    if (!tujuan) {
        return;
    }

    const mulai = performance.now();
    const langkah = (kini) => {
        const t = Math.min(1, (kini - mulai) / 900);
        el.textContent = t < 1 ? asli.replace(/[\d.]+/, Math.round(tujuan * (1 - (1 - t) ** 3)).toLocaleString('id-ID')) : asli;

        if (t < 1) {
            requestAnimationFrame(langkah);
        }
    };

    requestAnimationFrame(langkah);
};

export function pasangGerak(tenang) {
    // Dibaca CSS untuk gerak yang terus berjalan (kunang-kunang, napas, ombak).
    document.documentElement.classList.toggle('gerak', !tenang());

    if (tenang()) {
        return;
    }

    // Judul beranda mendarat sekata demi sekata. Hurufnya sudah terbaca sejak awal.
    document.querySelectorAll('[data-judul] > span').forEach((kata, i) => jalankan(kata, [
        { transform: 'translateY(-38px) rotate(-5deg) scale(1.12)' },
        { transform: 'none' },
    ], 720, { delay: 80 + i * 110 }));

    saatTerlihat('[data-lamin]', nyalakanLamin);
    saatTerlihat('.bagan', (bagan) => bukaBagan(bagan));

    saatTerlihat('[data-lambang]', (daftar) => [...daftar.children].forEach((li, i) => jalankan(li.querySelector('img'), [
        { transform: 'scale(.7) rotate(-12deg)' },
        { transform: 'none' },
    ], 620, { delay: i * 70 })));

    document.querySelectorAll('[data-masuk]').forEach((el) => jalankan(el, [
        { opacity: 0, transform: 'scale(.86) translateY(12px)' },
        { opacity: 1, offset: 0.4 },
        { transform: 'none' },
    ], 620));

    document.querySelectorAll('[data-kabar-bayar]').forEach((el) => {
        jalankan(el, [{ opacity: 0, transform: 'scale(.4) rotate(-14deg)' }, { opacity: 1, offset: 0.35 }, { transform: 'none' }], 680);

        if (el.dataset.kabarBayar === 'baik') {
            percik(el);
        }
    });

    saatTerlihat('[data-hitung]', hitungNaik);

    // Kain sabuk terulur dari ujung kirinya.
    saatTerlihat('[data-ikat] > li > :first-child', (sabuk) => jalankan(sabuk, [
        { transform: 'scaleX(0)', transformOrigin: '0 50%' },
        { transform: 'none', transformOrigin: '0 50%' },
    ], 620));

    // Cap kuitansi ditekan ke kertas.
    document.querySelectorAll('[data-cap]').forEach((el) => jalankan(el.parentElement, [
        { transform: 'scale(1.18) rotate(-3deg)', opacity: 0 },
        { transform: 'scale(.97)', opacity: 1, offset: 0.55 },
        { transform: 'none' },
    ], 520, { delay: 320, easing: 'ease-in' }));

    // Dua angka kode jatuh terakhir, supaya mata berhenti di situ.
    document.querySelectorAll('[data-kode]').forEach((el) => jalankan(el, [
        { opacity: 0, transform: 'translateY(-55%)' },
        { opacity: 1, offset: 0.4 },
        { transform: 'none' },
    ], 620, { delay: 220 }));

    // Daftar bertingkat di HP: anaknya turun saat dibuka.
    document.querySelectorAll('details > summary').forEach((judul) => judul.addEventListener('click', () => {
        if (judul.parentElement.open) {
            return;
        }

        requestAnimationFrame(() => [...judul.parentElement.children].slice(1).forEach((isi) => jalankan(isi, [
            { opacity: 0, transform: 'translateY(-10px)' },
            { opacity: 1, transform: 'none' },
        ], 260, { easing: HALUS })));
    }));
}
