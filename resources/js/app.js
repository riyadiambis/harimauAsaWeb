import Alpine from 'alpinejs';
import { pasangGerak } from './gerak.js';
import { fotoKartu, qrLangsung, unduhKartu } from './kartu.js';

window.Alpine = Alpine;
Alpine.data('fotoKartu', fotoKartu);
Alpine.data('unduhKartu', unduhKartu);
Alpine.data('qrLangsung', qrLangsung);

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

    // Sekali saat bagiannya terlihat: harimaunya tumbuh dari sabuk pertama.
    init() {
        if (tenang()) {
            return;
        }

        const pengamat = new IntersectionObserver(([m]) => {
            if (!m.isIntersecting) {
                return;
            }

            pengamat.disconnect();
            daftar.slice(0, awal).forEach((_, i) => setTimeout(() => !this.dipilih && this.tampilkan(i + 1), i * 420));
        }, { threshold: 0.4 });

        pengamat.observe(this.$refs.harimau);
    },

    get aktif() {
        return this.daftar[this.n - 1];
    },

    pilih(n) {
        this.dipilih = true;
        this.tampilkan(n);
    },

    tampilkan(n) {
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

// Menunggu uang QRIS masuk. Server yang bertanya ke Midtrans, halaman ini hanya
// menanyakan hasilnya, dan berhenti bertanya selama tabnya tidak terlihat.
Alpine.data('tungguQris', (alamat, habis) => ({
    sisa: habis - Date.now(),
    kabar: 'Menunggu pembayaranmu',

    init() {
        const jam = setInterval(() => {
            this.sisa = habis - Date.now();

            if (this.sisa <= 0) {
                clearInterval(jam);
                window.location.reload();
            }
        }, 1000);

        const tanya = () => document.hidden || this.tanya();

        setInterval(tanya, 5000);
        // Kembali dari aplikasi bank: langsung ditanyakan, tidak menunggu giliran.
        document.addEventListener('visibilitychange', tanya);
    },

    async tanya() {
        try {
            const jawab = await fetch(alamat, { headers: { Accept: 'application/json' } });
            const { status } = await jawab.json();

            if (jawab.ok && status !== 'menunggu') {
                this.kabar = status === 'dibayar' ? 'Uangnya sudah masuk' : 'Kodenya sudah tidak berlaku';
                window.location.reload();
            }
        } catch {
            // Sinyal putus sebentar. Dicoba lagi di giliran berikutnya.
        }
    },

    get teks() {
        return `${Math.max(1, Math.ceil(this.sisa / 60000))} menit`;
    },

    get persen() {
        return Math.max(0, Math.min(100, this.sisa / 9000));
    },
}));

// Pengingat bayar di perangkat ini. Izinnya diminta hanya sesudah tombol ditekan.
Alpine.data('pengingat', (kunci, alamat, token) => ({
    bisa: false,
    nyala: false,
    sibuk: false,
    kabar: '',
    penjelasan: 'Perangkat ini memberi tahu kalau kasmu belum dibayar: tanggal 3, hari terakhir, dan sehari sesudahnya.',

    async init() {
        if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
            this.penjelasan = /iPhone|iPad/.test(navigator.userAgent)
                ? 'Di iPhone, tambahkan web ini ke layar utama dulu: tekan Bagikan, lalu Tambah ke Layar Utama. Sesudah itu buka dari ikonnya.'
                : 'Browser ini belum bisa menerima pengingat. Coba lewat Chrome.';

            return;
        }

        this.bisa = true;
        const reg = await navigator.serviceWorker.ready;
        this.nyala = (await reg.pushManager.getSubscription()) !== null && Notification.permission === 'granted';
    },

    kirim(metode, isi) {
        return fetch(alamat, { method: metode, headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify({ alamat: isi }) });
    },

    async ganti() {
        this.sibuk = true;
        this.kabar = '';

        try {
            const reg = await navigator.serviceWorker.ready;
            const lama = await reg.pushManager.getSubscription();

            if (this.nyala) {
                if (lama) {
                    await this.kirim('DELETE', lama.endpoint);
                    await lama.unsubscribe();
                }
                this.nyala = false;
                this.kabar = 'Pengingat di perangkat ini sudah mati.';

                return;
            }

            if ((await Notification.requestPermission()) !== 'granted') {
                this.kabar = 'Izin notifikasinya ditolak. Nyalakan lagi lewat setelan situs di browsermu.';

                return;
            }

            const byte = Uint8Array.from(atob(kunci.replace(/-/g, '+').replace(/_/g, '/')), (h) => h.charCodeAt(0));
            const baru = lama ?? (await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: byte }));
            const jawaban = await this.kirim('POST', baru.endpoint);

            if (!jawaban.ok) {
                await baru.unsubscribe();
                throw new Error(jawaban.status);
            }

            this.nyala = true;
            this.kabar = (await jawaban.json()).terkirim ? 'Menyala. Notifikasi percobaannya sedang dikirim.' : 'Menyala, tetapi notifikasi percobaannya belum terkirim. Coba matikan lalu nyalakan lagi.';
        } catch {
            this.kabar = 'Belum berhasil. Periksa internetmu, lalu coba lagi.';
        } finally {
            this.sibuk = false;
        }
    },
}));

// Di HP memakai menu bagikan bawaannya. Selain itu, tautannya membuka WhatsApp.
Alpine.data('bagikan', (judul, alamat) => ({
    bagi(e) {
        if (navigator.share && window.matchMedia('(pointer: coarse)').matches) {
            e.preventDefault();
            navigator.share({ title: judul, url: alamat }).catch(() => {});
        }
    },
}));

// Tombol yang ditekan berubah jadi sedang bekerja, dan tekanan kedua diabaikan.
// Penting saat sinyal pelan: satu orang tidak mengirim bukti dua kali.
document.addEventListener('submit', (e) => {
    const tombol = e.submitter;

    if (e.defaultPrevented || !tombol || e.target.target === '_blank') {
        return;
    }

    if (tombol.getAttribute('aria-busy') === 'true') {
        e.preventDefault();

        return;
    }

    tombol.setAttribute('aria-busy', 'true');
});

// Kembali lewat tombol kembali: tombolnya bisa dipakai lagi.
window.addEventListener('pageshow', () => document.querySelectorAll('[aria-busy="true"]').forEach((t) => t.removeAttribute('aria-busy')));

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

// Foto galeri dibuka di tempat. Tanpa JavaScript, tautannya tetap membuka fotonya.
Alpine.data('galeri', (foto) => ({
    foto,
    n: 0,

    get aktif() {
        return this.foto[this.n];
    },

    // Foto kecilnya membesar jadi foto penuh, di browser yang mendukungnya.
    ganti(kerja, asal) {
        if (!asal || tenang() || !document.startViewTransition) {
            kerja();

            return;
        }

        asal.style.viewTransitionName = 'foto';
        document.startViewTransition(async () => {
            asal.style.viewTransitionName = '';
            kerja();
            await this.$nextTick();
        });
    },

    buka(i, asal) {
        this.ganti(() => {
            this.n = i;
            this.$refs.layar.showModal();
        }, asal);
    },

    geser(arah) {
        this.n = (this.n + arah + this.foto.length) % this.foto.length;

        if (!tenang()) {
            this.$refs.besar.animate([{ opacity: 0, transform: `translateX(${arah * 28}px)` }, { opacity: 1, transform: 'none' }], { duration: 260, easing: 'cubic-bezier(.2,.8,.2,1)' });
        }
    },
}));

// Pesilat di pemandangan bertarung.
// Skripnya hanya diunduh di halaman yang menampilkannya, sesudah isinya terbaca.
document.querySelectorAll('img[data-pertarungan]').forEach(async (gambar) => {
    const kendali = gambar.dataset.pertarungan === 'penuh';

    // Halaman masuk dan daftar: hanya di komputer, dan tidak punya tombol jeda
    // sehingga tidak dipasang sama sekali saat gerak dikurangi.
    if (!kendali && (tenang() || !window.matchMedia('(min-width: 768px)').matches)) {
        return;
    }

    const { Pertarungan } = await import('./pertarungan.js');

    new Pertarungan(gambar, {
        kosong: gambar.dataset.kosong,
        kendali,
        langsung: !tenang(),
        // Menyala sendiri, kecuali pengunjung pernah mematikannya.
        bersuara: simpanan((s) => s.getItem(KUNCI_SUARA)) !== 'mati',
        saatSuara: (nyala) => simpanan((s) => s.setItem(KUNCI_SUARA, nyala ? 'nyala' : 'mati')),
        saatDiputar: () => {
            simpanan((s) => s.setItem(KUNCI_GERAK, 'ya'));
            document.documentElement.classList.add('gerak');
        },
    });
});

Alpine.start();
pasangGerak(tenang);

// Garis di atas layar begitu tautan ditekan. Di jaringan lambat, tanpa ini
// tekanannya terasa tidak masuk.
document.addEventListener('click', (e) => {
    const a = e.target.closest?.('a[href]');

    if (!a || e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || a.target || a.origin !== window.location.origin || a.hasAttribute('download') || a.pathname.endsWith('/unduh')) {
        return;
    }

    if (a.pathname !== window.location.pathname || a.search !== window.location.search) {
        document.documentElement.classList.add('pindah');
    }
});

window.addEventListener('pageshow', () => document.documentElement.classList.remove('pindah'));

// Gambar yang gagal karena sinyal putus dicoba lagi dua kali.
const ulangGambar = (img) => {
    const ke = Number(img.dataset.ulang ?? 0);

    if (ke < 2 && img.src.startsWith(window.location.origin)) {
        img.dataset.ulang = ke + 1;
        setTimeout(() => {
            const alamat = img.src;
            img.src = '';
            img.src = alamat;
        }, 1200 * (ke + 1));
    }
};

document.addEventListener('error', (e) => e.target instanceof HTMLImageElement && ulangGambar(e.target), true);
document.querySelectorAll('img').forEach((img) => img.complete && img.naturalWidth === 0 && img.getAttribute('src') && img.loading !== 'lazy' && ulangGambar(img));

// Gambar, skrip, dan huruf disimpan di perangkat. Yang belum terbuka disiapkan
// sesudah halaman ini selesai, kecuali perangkatnya sedang menghemat data.
if ('serviceWorker' in navigator) {
    window.addEventListener('load', async () => {
        try {
            await navigator.serviceWorker.register('/sw.js');
            const { active } = await navigator.serviceWorker.ready;

            if (!navigator.connection?.saveData) {
                setTimeout(() => active.postMessage('siapkan-gambar'), 1500);
            }
        } catch {
            // Tanpa penyimpan, webnya tetap jalan seperti biasa.
        }
    });
}
