/**
 * Air dan cahaya bulan di pemandangan beranda. Digambar di atas lembah-kosong.svg
 * dengan koordinat yang sama, di belakang pesilat.
 *
 * Diperbarui sekitar 30 kali per detik, bukan 60: geraknya pelan, jadi bedanya
 * tidak kelihatan, sedangkan kerjanya separuh.
 */
const BULAN = [1240, 230];
// Bagian sungai yang tidak tertutup tepian. Semua gerak air dipotong di sini.
const SUNGAI = 'M0 806L200 806L330 784L372 744H1090L1030 772L966 808L972 838L996 880L900 884Q700 904 470 876Q220 846 0 898Z';
const f1 = (n) => n.toFixed(1);

export class Alam {
    constructor(buat, svg) {
        this.buat = buat;
        this.tunda = 0;
        this.waktu = 0;
        this.riak = [];
        this.ikan = { mulai: 5200 };
        this.bintang = { mulai: 3000 };

        const defs = buat('defs', {}, svg);
        const gradasi = (id, tag, letak, henti) => {
            const g = buat(tag, { id, ...letak }, defs);
            henti.forEach(([offset, warna, kabut]) => buat('stop', { offset, 'stop-color': warna, 'stop-opacity': kabut }, g));
        };

        buat('path', { d: SUNGAI }, buat('clipPath', { id: 'alam-sungai' }, defs));
        gradasi('alam-sinar', 'linearGradient', { gradientUnits: 'userSpaceOnUse', x1: BULAN[0], y1: BULAN[1], x2: 700, y2: 860 }, [[0.04, '#ffe6b8', 0.3], [0.5, '#ffe6b8', 0.13], [1, '#ffe6b8', 0]]);
        gradasi('alam-pendar', 'radialGradient', {}, [[0, '#ffe6b8', 0.6], [0.45, '#ffe6b8', 0.2], [1, '#ffe6b8', 0]]);

        const langit = buat('g', {}, svg);
        this.pendar = buat('circle', { cx: BULAN[0], cy: BULAN[1], r: 250, fill: 'url(#alam-pendar)', opacity: 0 }, langit);
        // Berkas sinar menyebar dari bulan ke arah sungai.
        this.sinar = [[-1180, 560], [-900, 700], [-640, 760], [-400, 780]].map(([dx, dy], i) => ({
            el: buat('path', { d: `M${BULAN[0] + 34 - i * 6} ${BULAN[1] + 40 + i * 8}L${BULAN[0] - 62 + i * 12} ${BULAN[1] - 24 + i * 18}L${BULAN[0] + dx - 90} ${BULAN[1] + dy}L${BULAN[0] + dx + 90} ${BULAN[1] + dy + 60}Z`, fill: 'url(#alam-sinar)', opacity: 0 }, langit),
            f: i * 1.7,
        }));
        this.awan = [[176, 60, 46, 0], [286, 88, 34, 420]].map(([y, rx, ry, geser], i) => {
            const el = buat('g', { fill: '#1d3576', opacity: 0 }, langit);
            [[-rx, 8, rx, ry * 0.4], [0, 0, rx * 1.2, ry * 0.55], [rx, 9, rx * 0.9, ry * 0.36]].forEach(([cx, cy, x, r]) => buat('ellipse', { cx, cy, rx: x, ry: r }, el));

            return { el, y, geser, laju: 0.017 + i * 0.008 };
        });
        this.meteor = buat('path', { stroke: '#ffffff', 'stroke-width': 3.5, 'stroke-linecap': 'round', opacity: 0 }, langit);

        this.air = buat('g', { 'clip-path': 'url(#alam-sungai)', fill: 'none', 'stroke-linecap': 'round' }, svg);
        // Ombak: garis panjang yang digeser satu panjang gelombang lalu diulang.
        this.ombak = [[772, 5, 90, 0.5, '#ffe0b0', 3], [798, 7, 130, 0.42, '#eef2ff', 3.5], [828, 9, 170, 0.34, '#eef2ff', 4], [856, 11, 220, 0.26, '#eef2ff', 5]].map(([y, tinggi, panjang, kabut, stroke, tebal], i) => {
            let d = `M${-panjang * 2} ${y}`;
            for (let x = -panjang * 2; x < 1200 + panjang * 2; x += panjang) {
                d += `q${panjang / 4} ${-tinggi} ${panjang / 2} 0t${panjang / 2} 0`;
            }

            return { el: buat('path', { d, stroke, 'stroke-width': tebal, opacity: 0, 'stroke-dasharray': `${panjang * 0.7} ${panjang * 0.5}` }, this.air), panjang, kabut, laju: (i % 2 ? 1 : -1) * (0.022 + i * 0.009), f: i };
        });
        // Kilau bulan di air, makin rapat ke kanan, ke arah datangnya cahaya.
        this.kilau = Array.from({ length: 30 }, (_, i) => {
            const maju = Math.sqrt(((i * 37) % 30) / 30);
            const [x, y, w] = [430 + maju * 520, 752 + ((i * 53) % 112), 8 + ((i * 17) % 26)];

            return { el: buat('path', { d: `M${f1(x - w)} ${y}H${f1(x + w)}`, stroke: i % 3 ? '#ffeccb' : '#ffffff', 'stroke-width': 3 + (i % 3), opacity: 0 }, this.air), f: i * 2.1, laju: 1.4 + (i % 5) * 0.5 };
        });
        this.badanIkan = buat('path', { d: 'M-17 0Q0 -12 15 0L25 -9V9L15 0Q0 12 -17 0Z', fill: '#080f2c', opacity: 0 }, svg);
    }

    /** Lingkaran air melebar dari satu titik. */
    riakkan(x, y, kuat = 1) {
        for (let i = 0; i < 3; i++) {
            this.riak.push({ x, y, kuat, umur: -i * 220, el: this.buat('ellipse', { cx: f1(x), cy: f1(y), stroke: '#eef2ff', opacity: 0 }, this.air) });
        }
    }

    lukis(nyata) {
        this.waktu += nyata;
        this.tunda += nyata;
        if (this.tunda < 30) {
            return;
        }
        const dt = this.tunda;
        this.tunda = 0;
        const w = this.waktu / 1000;

        const napas = 0.5 + 0.5 * Math.sin(w * 1.1);
        this.pendar.setAttribute('opacity', (0.35 + napas * 0.6).toFixed(2));
        this.pendar.setAttribute('r', f1(215 + napas * 65));
        this.sinar.forEach(({ el, f }) => {
            el.setAttribute('opacity', (0.25 + 0.6 * (0.5 + 0.5 * Math.sin(w * 0.7 + f))).toFixed(2));
            el.setAttribute('transform', `rotate(${f1(Math.sin(w * 0.32 + f) * 3.5)} ${BULAN[0]} ${BULAN[1]})`);
        });
        this.awan.forEach(({ el, y, geser, laju }) => {
            const x = 1700 - ((this.waktu * laju + geser) % 900);
            el.setAttribute('transform', `translate(${f1(x)} ${y})`);
            el.setAttribute('opacity', (0.62 * Math.max(0, 1 - Math.abs(x - BULAN[0]) / 400)).toFixed(2));
        });

        this.ombak.forEach(({ el, panjang, kabut, laju, f }) => {
            // Pola garis putusnya 1,2 gelombang, jadi berulang tiap 6 gelombang.
            const geser = (this.waktu * laju) % (panjang * 1.2);
            el.setAttribute('stroke-dashoffset', f1(-geser));
            el.setAttribute('transform', `translate(0 ${f1(Math.sin(w * 1.3 + f) * 4)})`);
            el.setAttribute('opacity', (kabut * (0.75 + 0.25 * Math.sin(w * 0.9 + f * 2))).toFixed(2));
        });
        this.kilau.forEach(({ el, f, laju }) => el.setAttribute('opacity', (Math.max(0, Math.sin(w * laju + f)) ** 2 * 0.95).toFixed(2)));

        this.riak = this.riak.filter((r) => {
            r.umur += dt;
            const t = Math.max(0, r.umur / 1500);
            if (t >= 1) {
                r.el.remove();

                return false;
            }
            r.el.setAttribute('rx', f1(6 + t * 120 * r.kuat));
            r.el.setAttribute('ry', f1(2 + t * 24 * r.kuat));
            r.el.setAttribute('stroke-width', f1(5 * (1 - t) + 0.5));
            r.el.setAttribute('opacity', r.umur > 0 ? (0.8 * (1 - t)).toFixed(2) : 0);

            return true;
        });

        this.lukisIkan();
        this.lukisMeteor();
    }

    lukisIkan() {
        const i = this.ikan;
        const t = (this.waktu - i.mulai) / 950;
        if (t < 0) {
            return;
        }
        if (!i.lompat) {
            i.lompat = true;
            i.x = 500 + Math.random() * 90;
            this.riakkan(i.x, 822, 0.45);
        }
        if (t >= 1) {
            this.riakkan(i.x + 116, 822, 0.6);
            this.badanIkan.setAttribute('opacity', 0);
            this.ikan = { mulai: this.waktu + 6000 + Math.random() * 5000 };

            return;
        }
        // Badan ikan menghadap kiri, jadi dibalik supaya maju ke kanan.
        const naik = 4 * t * (1 - t);
        this.badanIkan.setAttribute('transform', `translate(${f1(i.x + t * 116)} ${f1(822 - naik * 92)}) rotate(${f1((t * 2 - 1) * 58)}) scale(-1 1)`);
        this.badanIkan.setAttribute('opacity', 1);
    }

    lukisMeteor() {
        const b = this.bintang;
        const t = (this.waktu - b.mulai) / 800;
        if (t < 0) {
            return;
        }
        if (t >= 1) {
            this.meteor.setAttribute('opacity', 0);
            this.bintang = { mulai: this.waktu + 7000 + Math.random() * 7000, x: 620 + Math.random() * 380 };

            return;
        }
        const [x, y] = [(b.x ?? 900) + t * 260, 60 + t * 130];
        this.meteor.setAttribute('d', `M${f1(x)} ${f1(y)}L${f1(x - 90 * Math.min(1, t * 3))} ${f1(y - 45 * Math.min(1, t * 3))}`);
        this.meteor.setAttribute('opacity', Math.sin(t * Math.PI).toFixed(2));
    }
}
