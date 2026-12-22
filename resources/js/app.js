import Alpine from 'alpinejs';
import { Pertarungan } from './pertarungan.js';

window.Alpine = Alpine;

const tenang = window.matchMedia('(prefers-reduced-motion: reduce)');

// Pemilih sabuk di beranda. Datanya dikirim dari Blade supaya isi pertama tetap
// terbaca walau JavaScript gagal dimuat.
Alpine.data('pemilihSabuk', (daftar, awal) => ({
    daftar,
    n: awal,

    get aktif() {
        return this.daftar[this.n - 1];
    },

    pilih(n) {
        if (n === this.n) {
            return;
        }

        this.n = n;

        if (tenang.matches) {
            return;
        }

        // Pegas hanya untuk ukuran dan posisi. Kejernihan tidak boleh memantul.
        this.$refs.harimau.animate(
            [{ transform: 'scale(.86) translateY(10px)' }, { transform: 'none' }],
            { duration: 520, easing: 'cubic-bezier(.3,1.5,.5,1)' }
        );
        this.$refs.harimau.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 200 });
    },
}));

// Menu bawah HP: menandai bagian yang sedang terlihat.
Alpine.data('menuBawah', (bagian) => ({
    aktif: bagian[0],

    init() {
        const pengamat = new IntersectionObserver(
            (masuk) => masuk.forEach((m) => m.isIntersecting && (this.aktif = m.target.id)),
            { rootMargin: '-45% 0px -50% 0px' }
        );

        bagian.forEach((id) => {
            const el = document.getElementById(id);

            if (el) {
                pengamat.observe(el);
            }
        });
    },
}));

// Pesilat di pemandangan bertarung. Saat gerak dikurangi, gambar diamnya tetap dipakai.
document.querySelectorAll('img[data-pertarungan]').forEach((gambar) => {
    const lebarCukup = gambar.dataset.pertarungan !== 'komputer' || window.matchMedia('(min-width: 768px)').matches;

    if (!tenang.matches && lebarCukup) {
        new Pertarungan(gambar, {
            kosong: gambar.dataset.kosong,
            kendali: gambar.dataset.pertarungan === 'penuh',
        });
    }
});

Alpine.start();
