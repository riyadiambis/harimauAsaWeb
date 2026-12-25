// BR-57: memotong foto dan mengunduh kartu. Fotonya dikecilkan di
// HP sebelum dikirim, jadi kiriman 5 MB menjadi sekitar 100 KB.
const LEBAR = 520;
const TINGGI = 800;

export function fotoKartu() {
    return {
        gambar: null,
        zum: 1,
        x: 0.5,
        y: 0.3,
        galat: '',
        kirim: false,

        async pilih(e) {
            const berkas = e.target.files[0];
            this.galat = '';

            if (!berkas) {
                return;
            }

            try {
                this.gambar = await createImageBitmap(berkas, { imageOrientation: 'from-image' });
            } catch {
                this.gambar = null;
                this.galat = 'Foto ini tidak bisa dibuka. Pakai JPG, PNG, atau WebP.';
                e.target.value = '';

                return;
            }

            this.zum = 1;
            this.x = 0.5;
            this.y = 0.3;
            this.$nextTick(() => this.gambarkan());
        },

        // Bagian foto yang masuk ke bingkai, dalam piksel foto aslinya.
        potongan() {
            const skala = Math.max(LEBAR / this.gambar.width, TINGGI / this.gambar.height) * this.zum;
            const l = LEBAR / skala;
            const t = TINGGI / skala;

            return { skala, l, t, x: (this.gambar.width - l) * this.x, y: (this.gambar.height - t) * this.y };
        },

        gambarkan() {
            const p = this.potongan();
            const c = this.$refs.bingkai.getContext('2d');
            c.fillStyle = '#e01b22';
            c.fillRect(0, 0, LEBAR, TINGGI);
            c.imageSmoothingQuality = 'high';
            c.drawImage(this.gambar, p.x, p.y, p.l, p.t, 0, 0, LEBAR, TINGGI);
        },

        geser(dx, dy) {
            const p = this.potongan();
            const batas = (n) => Math.min(1, Math.max(0, n));
            const sisaX = this.gambar.width - p.l;
            const sisaY = this.gambar.height - p.t;
            this.x = sisaX > 1 ? batas(this.x - dx / p.skala / sisaX) : 0.5;
            this.y = sisaY > 1 ? batas(this.y - dy / p.skala / sisaY) : 0.5;
            this.gambarkan();
        },

        tarik(e) {
            if (e.buttons === 0 || !this.gambar) {
                return;
            }

            const k = LEBAR / this.$refs.bingkai.clientWidth;
            this.geser(e.movementX * k, e.movementY * k);
        },

        async simpan(e) {
            if (!this.gambar || this.kirim) {
                return;
            }

            e.preventDefault();
            this.kirim = true;
            const isi = await new Promise((r) => this.$refs.bingkai.toBlob(r, 'image/jpeg', 0.88));
            const wadah = new DataTransfer();
            wadah.items.add(new File([isi], 'foto.jpg', { type: 'image/jpeg' }));
            this.$refs.berkas.files = wadah.files;
            this.$refs.formulir.submit();
        },
    };
}

const jadiData = async (alamat) => {
    // QR sudah berupa data. Mengambilnya lagi ditolak CSP.
    if (String(alamat).startsWith('data:')) {
        return alamat;
    }

    const isi = await (await fetch(alamat)).blob();

    return new Promise((selesai, gagal) => {
        const baca = new FileReader();
        baca.onload = () => selesai(baca.result);
        baca.onerror = gagal;
        baca.readAsDataURL(isi);
    });
};

const polos = (t) => t.trim().replace(/^["']|["']$/g, '');

// Gambar SVG tidak bisa memakai huruf halaman, jadi hurufnya ikut ditanam.
const hurufTertanam = async (nama) => {
    const aturan = [...document.styleSheets].flatMap((s) => {
        try {
            return [...s.cssRules];
        } catch {
            return [];
        }
    }).filter((a) => a instanceof CSSFontFaceRule && polos(a.style.getPropertyValue('font-family')) === nama && !/^U\+(?!0{1,4}(-|$))/i.test(a.style.getPropertyValue('unicode-range') || 'U+0000'));

    return (await Promise.all(aturan.map(async (a) => {
        const alamat = a.style.getPropertyValue('src').match(/url\(["']?([^"')]+)/)?.[1];

        if (!alamat) {
            return '';
        }

        const data = await jadiData(new URL(alamat, a.parentStyleSheet.href ?? location.href));

        return `@font-face{font-family:${JSON.stringify(nama)};font-weight:${a.style.getPropertyValue('font-weight') || 400};src:url(${data})}`;
    }))).join('');
};

export function unduhKartu(nama) {
    return {
        sibuk: false,
        galat: '',

        async unduh() {
            this.sibuk = true;
            this.galat = '';

            try {
                const asli = document.querySelector('[data-kartu]');
                const huruf = polos(getComputedStyle(asli).fontFamily.split(',')[0]);
                const svg = asli.cloneNode(true);
                svg.removeAttribute('class');
                svg.setAttribute('width', 1600);
                svg.setAttribute('height', 1000);
                await Promise.all([...svg.querySelectorAll('image')].map(async (g) => g.setAttribute('href', await jadiData(g.getAttribute('href')))));
                const gaya = document.createElementNS('http://www.w3.org/2000/svg', 'style');
                gaya.textContent = await hurufTertanam(huruf);
                svg.prepend(gaya);
                svg.style.fontFamily = `${JSON.stringify(huruf)}, sans-serif`;

                const gambar = new Image();
                gambar.src = URL.createObjectURL(new Blob([new XMLSerializer().serializeToString(svg)], { type: 'image/svg+xml' }));
                await gambar.decode();
                // Safari kadang belum selesai memuat gambar di dalam SVG.
                await new Promise((r) => setTimeout(r, 150));

                const kanvas = document.createElement('canvas');
                kanvas.width = 1600;
                kanvas.height = 1000;
                kanvas.getContext('2d').drawImage(gambar, 0, 0, 1600, 1000);
                const isi = await new Promise((r) => kanvas.toBlob(r, 'image/png'));
                const tautan = document.createElement('a');
                tautan.href = URL.createObjectURL(isi);
                tautan.download = nama;
                tautan.click();
            } catch {
                this.galat = 'Kartunya belum bisa diunduh. Coba lagi, atau ambil tangkapan layar.';
            } finally {
                this.sibuk = false;
            }
        },
    };
}

// BR-64: QR berumur pendek. Diganti selama layarnya terbuka, dan layarnya dijaga tetap menyala.
export function qrLangsung(alamat) {
    return {
        qr: '',
        galat: '',
        jam: null,
        nyala: null,

        async buka() {
            this.$refs.layar.showModal();
            this.nyala = await navigator.wakeLock?.request('screen').catch(() => null);
            this.muat();
        },

        async muat() {
            clearTimeout(this.jam);

            if (!this.$refs.layar.open) {
                return;
            }

            let detik = 5;

            try {
                const jawab = await fetch(alamat, { headers: { Accept: 'application/json' }, cache: 'no-store' });

                if (!jawab.ok) {
                    throw new Error(jawab.status);
                }

                ({ qr: this.qr, detik } = await jawab.json());
                this.galat = '';
                this.$refs.sisa.animate([{ transform: 'scaleX(1)' }, { transform: 'scaleX(0)' }], { duration: detik * 1000, fill: 'forwards' });
            } catch {
                this.qr = '';
                this.galat = 'QR tidak bisa dimuat. Periksa internetmu, nanti dicoba lagi sendiri.';
            }

            this.jam = setTimeout(() => this.muat(), detik * 1000);
        },

        tutup() {
            clearTimeout(this.jam);
            this.qr = '';
            this.nyala?.release();
            this.nyala = null;
        },
    };
}
