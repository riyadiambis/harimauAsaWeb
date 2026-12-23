import Alpine from 'alpinejs';
import { Pertarungan } from './pertarungan.js';

window.Alpine = Alpine;

// Gerak dimatikan bila perangkat memintanya, kecuali pengunjung sudah menekan
// "Putar animasi". Pilihannya diingat di browser itu saja.
const KUNCI_GERAK = 'harimau-gerak';
const KUNCI_SUARA = 'harimau-suara';
const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)');
const simpanan = (kerja) => {
    try {
        return kerja(window.localStorage);
    } catch {
        return null;
    }
};
const tenang = () => kurangiGerak.matches && simpanan((s) => s.getItem(KUNCI_GERAK)) !== 'ya';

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

        if (tenang()) {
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

// Sisa waktu kode bayar. Habis waktunya, halamannya dimuat ulang supaya nominal
// yang sudah tidak berlaku tidak tertinggal di layar.
Alpine.data('sisaKode', (habis, lama) => ({
    sisa: habis - Date.now(),

    init() {
        const jam = setInterval(() => {
            this.sisa = habis - Date.now();

            if (this.sisa <= 0) {
                clearInterval(jam);
                window.location.reload();
            }
        }, 1000);
    },

    get teks() {
        const menit = Math.max(1, Math.ceil(this.sisa / 60000));
        const j = Math.floor(menit / 60);

        return [j && `${j} jam`, menit % 60 && `${menit % 60} menit`].filter(Boolean).join(' ');
    },

    get persen() {
        return Math.max(0, Math.min(100, (this.sisa / lama) * 100));
    },
}));

Alpine.data('salin', (isi) => ({
    sudah: false,

    async salin() {
        try {
            await navigator.clipboard.writeText(isi);
        } catch {
            // Papan klip ditolak di alamat tanpa https: pilih teksnya saja.
            window.getSelection().selectAllChildren(this.$refs.isi);

            return;
        }

        this.sudah = true;
        setTimeout(() => (this.sudah = false), 2500);
    },
}));

// Pratinjau bukti, supaya salah pilih gambar ketahuan sebelum dikirim.
Alpine.data('unggahBukti', (batas) => ({
    gambar: null,
    galat: '',
    mengirim: false,

    pilih(e) {
        const berkas = e.target.files[0];

        if (this.gambar) {
            URL.revokeObjectURL(this.gambar);
        }

        this.gambar = null;
        this.galat = '';

        if (!berkas) {
            return;
        }

        if (berkas.size > batas) {
            this.galat = 'Gambarnya lebih dari 4 MB. Kirim tangkapan layarnya saja.';
            e.target.value = '';

            return;
        }

        this.gambar = URL.createObjectURL(berkas);
    },
}));

// Pesilat di pemandangan bertarung.
document.querySelectorAll('img[data-pertarungan]').forEach((gambar) => {
    const kendali = gambar.dataset.pertarungan === 'penuh';

    // Halaman masuk dan daftar: hanya di komputer, dan tidak punya tombol jeda
    // sehingga tidak dipasang sama sekali saat gerak dikurangi.
    if (!kendali && (tenang() || !window.matchMedia('(min-width: 768px)').matches)) {
        return;
    }

    new Pertarungan(gambar, {
        kosong: gambar.dataset.kosong,
        kendali,
        langsung: !tenang(),
        // Menyala sendiri, kecuali pengunjung pernah mematikannya.
        bersuara: simpanan((s) => s.getItem(KUNCI_SUARA)) !== 'mati',
        saatSuara: (nyala) => simpanan((s) => s.setItem(KUNCI_SUARA, nyala ? 'nyala' : 'mati')),
        saatDiputar: () => simpanan((s) => s.setItem(KUNCI_GERAK, 'ya')),
    });
});

Alpine.start();
