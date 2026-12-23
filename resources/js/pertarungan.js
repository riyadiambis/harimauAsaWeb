/**
 * Dua pesilat di pemandangan beranda yang bertarung, lengkap dengan suaranya.
 *
 * Tanpa pustaka dan tanpa berkas audio. Gerak dihitung dari pose kunci (posisi
 * tangan dan kaki) lalu siku dan lutut dicari dengan IK dua tulang. Suara
 * disintesis Web Audio dan menyala sendiri. Bila browser menahannya, suara
 * mulai pada klik, sentuhan, atau ketikan pertama di halaman.
 *
 * Tanpa JavaScript, gambar aslinya (dengan pesilat diam) tetap tampil. Saat
 * perangkat meminta gerak dikurangi, pesilat diam dulu dan ada tombol untuk
 * memutarnya.
 */
import { Alam } from './alam.js';

const NS = 'http://www.w3.org/2000/svg';
const [LEBAR, TINGGI, TANAH] = [1600, 1000, 892];
const [PAHA, BETIS, BADAN, LENGAN, HASTA] = [42, 43, 47, 30, 33];
const WARNA = { tubuh: '#080f2c', ikat: '#f2913d', sabuk: '#e2503a', lampu: '#ffc061', debu: '#8d9ac8' };

// ---------------------------------------------------------------- pose
// Menghadap kanan, satuan piksel gambar, titik nol di tanah. Tangan dihitung dari bahu.
const pose = (hx, hy, condong, kd, kb, td, tb) => ({ hx, hy, condong, kdx: kd[0], kdy: kd[1], kbx: kb[0], kby: kb[1], tdx: td[0], tdy: td[1], tbx: tb[0], tby: tb[1], putar: 0 });
// Pose yang badannya sudah berputar sekian derajat. Positif berarti ke depan.
const berputar = (p, putar, ganti = {}) => ({ ...p, ...ganti, putar });

const SIAP = pose(0, 58, 10, [48, 0], [-52, 0], [54, -4], [10, 28]);
const SIAP2 = pose(3, 51, 14, [48, 0], [-52, 0], [52, 4], [16, 20]);
const ANCANG = pose(-12, 52, -6, [44, 0], [-54, 0], [42, 8], [-24, 18]);
const PUKUL = pose(16, 53, 25, [68, 0], [-60, 0], [2, 26], [63, -2]);
const PUKUL2 = pose(18, 50, 28, [68, 0], [-60, 0], [63, -8], [-6, 24]);
const TANGKIS = pose(-8, 58, -8, [44, 0], [-56, 0], [30, -34], [28, 4]);
const TANGKIS2 = pose(-12, 54, -13, [42, 0], [-60, 0], [32, 2], [24, -36]);
const TENDANG = pose(6, 76, -30, [4, 0], [78, 118], [22, 22], [-34, 16]);
const ELAK = pose(-6, 33, 40, [54, 0], [-58, 0], [36, -8], [28, 18]);
const SAPU = pose(-6, 30, -16, [76, 5], [-34, 0], [14, 30], [-34, 36]);
const LOMPAT = pose(0, 122, 14, [26, 66], [-18, 58], [42, -28], [-36, -26]);
const JONGKOK = pose(4, 34, 30, [40, 0], [-46, 0], [-20, 26], [-34, 20]);
const TERBANG = pose(20, 122, -22, [4, 76], [99, 132], [26, 14], [-38, 4]);
const TERPENTAL = pose(-16, 52, -24, [40, 0], [-64, 0], [34, -28], [32, -8]);
const TEGAK = pose(0, 82, 0, [12, 0], [-12, 0], [31, 2], [28, 6]);
const HORMAT = pose(-4, 79, 34, [12, 0], [-12, 0], [32, 0], [29, 4]);

const GULUNG = pose(0, 120, 30, [26, 78], [6, 70], [24, 22], [16, 26]);

// ---------------------------------------------------------------- jurus
// [lama ms, irama, pose kiri, x kiri, pose kanan, x kanan, kejadian saat mulai, kejadian saat tiba]
const [LEMBUT, CEPAT, NAIK] = [(t) => t * t * (3 - 2 * t), (t) => 1 - (1 - t) ** 4, (t) => 1 - (1 - t) ** 2];
const A = 0;
const B = 1;
const ALUR = [
    [360, LEMBUT, SIAP, 700, SIAP, 924],
    [260, LEMBUT, SIAP2, 718, SIAP2, 918],
    [260, LEMBUT, SIAP, 730, SIAP, 924],
    // kiri memukul, kanan menangkis
    [230, LEMBUT, ANCANG, 740, SIAP, 926],
    [130, CEPAT, PUKUL, 812, TANGKIS, 932, { desir: [A, 'tb'] }, { kena: [A, 'tb', 0.6] }],
    [110, LEMBUT, PUKUL, 814, TANGKIS, 938],
    [140, CEPAT, PUKUL2, 826, TANGKIS2, 948, { desir: [A, 'td'] }, { kena: [A, 'td', 0.6] }],
    [130, LEMBUT, PUKUL2, 826, TANGKIS2, 952],
    [300, LEMBUT, SIAP2, 776, SIAP, 930],
    // kanan menendang tinggi, kiri merunduk
    [190, LEMBUT, SIAP, 770, ANCANG, 916],
    [210, CEPAT, ELAK, 758, TENDANG, 884, { desir: [B, 'kb'] }],
    [130, LEMBUT, ELAK, 760, TENDANG, 880],
    // kiri menyapu, kanan melompat
    [230, LEMBUT, ELAK, 772, SIAP, 906],
    [230, CEPAT, SAPU, 796, LOMPAT, 912, { desir: [A, 'kd'] }],
    [150, LEMBUT, SAPU, 798, LOMPAT, 922],
    [190, NAIK, SIAP2, 770, JONGKOK, 934, null, { debu: [B, 0.6] }],
    [200, LEMBUT, SIAP, 748, SIAP2, 930],
    // kanan membalas dua pukulan
    [190, LEMBUT, SIAP, 736, ANCANG, 912],
    [130, CEPAT, TANGKIS, 716, PUKUL, 836, { desir: [B, 'tb'] }, { kena: [B, 'tb', 0.6] }],
    [150, CEPAT, TANGKIS2, 704, PUKUL2, 824, { desir: [B, 'td'] }, { kena: [B, 'td', 0.7] }],
    [140, LEMBUT, TANGKIS2, 700, PUKUL2, 822],
    [320, LEMBUT, SIAP2, 684, SIAP, 898],
    [260, LEMBUT, SIAP, 676, SIAP2, 906],
    // kiri menyerang beruntun
    [170, LEMBUT, ANCANG, 716, SIAP, 902],
    [100, CEPAT, PUKUL, 792, TANGKIS, 910, { desir: [A, 'tb'], bayangan: [A, 520] }, { kena: [A, 'tb', 0.5] }],
    [100, CEPAT, PUKUL2, 802, TANGKIS2, 920, { desir: [A, 'td'] }, { kena: [A, 'td', 0.5] }],
    [100, CEPAT, PUKUL, 812, TANGKIS, 930, { desir: [A, 'tb'] }, { kena: [A, 'tb', 0.6] }],
    [100, CEPAT, PUKUL2, 822, TANGKIS2, 940, { desir: [A, 'td'] }, { kena: [A, 'td', 0.8], gelombang: [A, 'td', 0.5] }],
    // kanan salto mundur
    [130, LEMBUT, PUKUL2, 822, JONGKOK, 946],
    [230, NAIK, SIAP2, 790, berputar(GULUNG, -190), 990, { debu: [B, 0.8], bayangan: [B, 460] }],
    [230, LEMBUT, SIAP, 760, berputar(JONGKOK, -360), 1034, null, { debu: [B, 0.9] }],
    [260, LEMBUT, SIAP2, 700, SIAP2, 1020],
    // beradu tendangan di udara
    [260, LEMBUT, berputar(JONGKOK, 0, { condong: 38 }), 640, berputar(JONGKOK, 0, { condong: 38 }), 978],
    [340, NAIK, TERBANG, 704, TERBANG, 902, { desir: [A, 'kb'], debu: [A, 0.9], debu2: [B, 0.9], bayangan: [A, 380], bayangan2: [B, 380] }, { kena: [A, 'kb', 1.3], gelombang: [A, 'kb', 1], cakar: [A, 'kb'], burung: true, cipratan: true, lambat: 620 }],
    [520, CEPAT, berputar(TERPENTAL, -360), 570, berputar(TERPENTAL, -360), 1030, null, { debu: [A, 1], debu2: [B, 1] }],
    [340, LEMBUT, SIAP2, 590, JONGKOK, 1016],
    [420, LEMBUT, SIAP, 660, SIAP, 950],
    // kiri tendangan terbang
    [260, LEMBUT, JONGKOK, 690, SIAP, 910],
    [330, NAIK, TERBANG, 816, TANGKIS, 934, { desir: [A, 'kb'], debu: [A, 0.5], bayangan: [A, 360] }, { kena: [A, 'kb', 1], gelombang: [A, 'kb', 0.8], cakar: [A, 'kb'], cipratan: true, lambat: 420 }],
    [460, CEPAT, JONGKOK, 806, berputar(TERPENTAL, -360), 1010, null, { debu: [A, 0.7] }],
    [380, LEMBUT, SIAP2, 776, SIAP2, 1000, { debu: [B, 0.8] }],
    [420, LEMBUT, SIAP, 748, SIAP, 970],
    [420, LEMBUT, SIAP2, 730, SIAP2, 944],
    [420, LEMBUT, SIAP, 712, SIAP, 930],
    // saling memberi hormat
    [620, LEMBUT, TEGAK, 712, TEGAK, 916],
    [420, LEMBUT, HORMAT, 712, HORMAT, 916, { gong: true, lampion: true }],
    [620, LEMBUT, HORMAT, 712, HORMAT, 916],
    [420, LEMBUT, TEGAK, 712, TEGAK, 916],
    [300, LEMBUT, TEGAK, 710, TEGAK, 918],
];

// ---------------------------------------------------------------- hitungan
const campur = (a, b, t) => a + (b - a) * t;

/** Sendi tengah dan ujung dari dua tulang. `arah` menentukan sisi tekukan. */
function tekuk(x1, y1, x2, y2, p, q, arah) {
    const jarak = Math.hypot(x2 - x1, y2 - y1) || 0.01;
    const d = Math.min(Math.max(jarak, Math.abs(p - q) + 0.5), p + q - 0.5);
    const sudut = Math.atan2(y2 - y1, x2 - x1);
    const a = Math.acos((p * p + d * d - q * q) / (2 * p * d)) * arah;

    return [x1 + p * Math.cos(sudut + a), y1 + p * Math.sin(sudut + a), x1 + d * Math.cos(sudut), y1 + d * Math.sin(sudut)];
}

const buat = (tag, atribut, induk) => {
    const el = document.createElementNS(NS, tag);
    Object.entries(atribut).forEach(([k, v]) => el.setAttribute(k, v));
    induk?.append(el);

    return el;
};
const f1 = (n) => n.toFixed(1);

class Pesilat {
    constructor(induk, hadap) {
        this.hadap = hadap;
        this.g = buat('g', { fill: 'none', 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }, induk);
        const garis = (warna, tebal) => buat('path', { stroke: warna, 'stroke-width': tebal }, this.g);
        this.lenganJauh = garis(WARNA.tubuh, 12);
        this.kakiJauh = garis(WARNA.tubuh, 16);
        this.kakiDekat = garis(WARNA.tubuh, 17);
        this.badan = garis(WARNA.tubuh, 18);
        this.kepala = buat('circle', { r: 15, fill: WARNA.tubuh }, this.g);
        this.lenganDekat = garis(WARNA.tubuh, 12);
        this.sabuk = garis(WARNA.sabuk, 6);
        this.ikat = garis(WARNA.ikat, 5);
        this.ekor = [0, 0];
        this.xLalu = null;
        this.titik = {};
    }

    gambar(p, x, waktu, dt) {
        const napas = Math.sin(waktu / 260 + (this.hadap > 0 ? 0 : 1.4)) * 1.6;
        const hy = p.hy + (p.kdy + p.kby < 20 ? napas : 0);
        const r = (p.condong * Math.PI) / 180;
        const [bx, by] = [p.hx + BADAN * Math.sin(r), -hy - BADAN * Math.cos(r)];
        const [kx, ky] = [bx + 28 * Math.sin(r * 0.7), by - 28 * Math.cos(r * 0.7)];
        const kaki = (fx, fy) => tekuk(p.hx, -hy, fx, -fy, PAHA, BETIS, -1);
        const tangan = (tx, ty) => tekuk(bx, by + 5, bx + tx, by + 5 + ty, LENGAN, HASTA, 1);
        const kd = kaki(p.kdx, p.kdy);
        const kb = kaki(p.kbx, p.kby);
        const td = tangan(p.tdx, p.tdy);
        const tb = tangan(p.tbx, p.tby);
        const telapak = ([, , ux, uy]) => `L${f1(ux + 13)} ${f1(uy + 1)}`;
        const d = (sx, sy, s) => `M${f1(sx)} ${f1(sy)}L${f1(s[0])} ${f1(s[1])}L${f1(s[2])} ${f1(s[3])}`;

        this.g.setAttribute('transform', `translate(${f1(x)} ${TANAH}) scale(${this.hadap} 1)${p.putar ? ` rotate(${f1(p.putar)} ${f1(p.hx)} ${f1(-hy)})` : ''}`);
        this.kakiDekat.setAttribute('d', d(p.hx, -hy, kd) + telapak(kd));
        this.kakiJauh.setAttribute('d', d(p.hx, -hy, kb) + telapak(kb));
        this.lenganDekat.setAttribute('d', d(bx, by + 5, td));
        this.lenganJauh.setAttribute('d', d(bx, by + 5, tb));
        this.badan.setAttribute('d', `M${f1(bx)} ${f1(by)}L${f1(p.hx)} ${f1(-hy)}`);
        this.kepala.setAttribute('cx', f1(kx));
        this.kepala.setAttribute('cy', f1(ky));

        // Ekor ikat kepala dan sabuk tertinggal di belakang gerak.
        const laju = this.xLalu === null || !dt ? 0 : ((x + this.hadap * kx - this.xLalu) / dt) * this.hadap;
        this.xLalu = x + this.hadap * kx;
        const ayun = Math.sin(waktu / 170) * 2;
        this.ekor[0] = campur(this.ekor[0], -13 - laju * 16, 0.18);
        this.ekor[1] = campur(this.ekor[1], 9 - Math.abs(laju) * 7 + ayun, 0.18);
        const [ex, ey] = [Math.max(-34, Math.min(12, this.ekor[0])), this.ekor[1]];
        this.ikat.setAttribute('d', `M${f1(kx + 13)} ${f1(ky - 5)}L${f1(kx - 13)} ${f1(ky - 5)}q${f1(ex * 0.5)} ${f1(-ey * 0.3)} ${f1(ex)} ${f1(ey)}`);
        this.sabuk.setAttribute('d', `M${f1(p.hx - 9)} ${f1(-hy - 4)}L${f1(p.hx + 10)} ${f1(-hy - 2)}M${f1(p.hx + 6)} ${f1(-hy - 3)}q${f1(ex * 0.2)} 12 ${f1(4 + ex * 0.45)} ${f1(25 - Math.abs(ex) * 0.2)}`);

        const dunia = (s) => [x + this.hadap * s[2], TANAH + s[3]];
        this.titik = { badan: dunia([0, 0, p.hx, -hy]), kd: dunia(kd), kb: dunia(kb), td: dunia(td), tb: dunia(tb), tanah: [x + this.hadap * p.hx, TANAH + 6] };
    }
}

// Bentuk lampion, burung, dan satu goresan cakar, digambar di titik nol.
const LAMPION = 'M-9 -13H9L12 9Q0 15 -12 9Z';
const SAYAP = (naik) => `M-13 ${f1(-naik)}Q-5 ${f1(-naik * 0.2 - 3)} 0 0Q5 ${f1(-naik * 0.2 - 3)} 13 ${f1(-naik)}`;

// ---------------------------------------------------------------- suara
class Suara {
    constructor() {
        const Konteks = window.AudioContext || window.webkitAudioContext;
        this.ctx = new Konteks();
        this.utama = this.ctx.createGain();
        this.utama.gain.value = 0;
        const batas = this.ctx.createDynamicsCompressor();
        this.utama.connect(batas).connect(this.ctx.destination);
        this.musik = this.ctx.createGain();
        this.musik.gain.value = 0.5;
        this.musik.connect(this.utama);

        const n = this.ctx.sampleRate;
        this.derau = this.ctx.createBuffer(1, n, n);
        const isi = this.derau.getChannelData(0);
        for (let i = 0; i < n; i++) {
            isi[i] = Math.random() * 2 - 1;
        }
        // Tangga nada lima nada, dipetik seperti sape'.
        this.nada = [196, 220, 261.63, 293.66, 329.63, 392, 440, 523.25].map((hz) => this.petik(hz));
        this.ketuk = 0;
        this.letak = 3;
    }

    /** Karplus-Strong: dawai dipetik dari derau yang dihaluskan berulang. */
    petik(hz) {
        const n = this.ctx.sampleRate;
        const panjang = Math.round(n / hz);
        const buf = this.ctx.createBuffer(1, Math.round(n * 1.6), n);
        const s = buf.getChannelData(0);
        for (let i = 0; i < s.length; i++) {
            s[i] = i < panjang ? Math.random() * 2 - 1 : 0.4975 * (s[i - panjang] + s[i - panjang + (i > panjang ? -1 : 0)]);
        }
        for (let i = 0; i < s.length; i++) {
            s[i] *= Math.min(1, (s.length - i) / 4000) * 0.5;
        }

        return buf;
    }

    bunyi(buf, keras, saat, tujuan, laju = 1) {
        const [src, g] = [this.ctx.createBufferSource(), this.ctx.createGain()];
        src.buffer = buf;
        src.playbackRate.value = laju;
        g.gain.value = keras;
        src.connect(g).connect(tujuan);
        src.start(saat);
    }

    sapuDerau(dari, ke, lama, keras, q = 1.2, tipe = 'bandpass', saat = this.ctx.currentTime, tujuan = this.utama) {
        const [src, saring, g] = [this.ctx.createBufferSource(), this.ctx.createBiquadFilter(), this.ctx.createGain()];
        src.buffer = this.derau;
        saring.type = tipe;
        saring.Q.value = q;
        saring.frequency.setValueAtTime(dari, saat);
        saring.frequency.exponentialRampToValueAtTime(ke, saat + lama);
        g.gain.setValueAtTime(0.0001, saat);
        g.gain.exponentialRampToValueAtTime(keras, saat + lama * 0.3);
        g.gain.exponentialRampToValueAtTime(0.0001, saat + lama);
        src.connect(saring).connect(g).connect(tujuan);
        src.start(saat, Math.random() * 0.5, lama + 0.05);
    }

    gendang(dari, ke, lama, keras, saat = this.ctx.currentTime, tujuan = this.utama) {
        const [o, g] = [this.ctx.createOscillator(), this.ctx.createGain()];
        o.frequency.setValueAtTime(dari, saat);
        o.frequency.exponentialRampToValueAtTime(ke, saat + lama * 0.6);
        g.gain.setValueAtTime(keras, saat);
        g.gain.exponentialRampToValueAtTime(0.0001, saat + lama);
        o.connect(g).connect(tujuan);
        o.start(saat);
        o.stop(saat + lama);
    }

    desir() {
        this.sapuDerau(420, 2600, 0.2, 0.6);
    }

    kena(kuat) {
        this.gendang(170, 48, 0.16 + kuat * 0.2, 0.5 + kuat * 0.4);
        this.sapuDerau(2400, 500, 0.07 + kuat * 0.05, 0.4 * kuat + 0.15, 0.8);
    }

    debu(kuat) {
        this.gendang(90, 45, 0.16, 0.35 * kuat);
        this.sapuDerau(700, 180, 0.22, 0.14 * kuat, 0.6, 'lowpass');
    }

    /** Benturan besar: gendang rendah, dentang, dan gemuruh yang memudar. */
    dentum() {
        const saat = this.ctx.currentTime;
        this.gendang(120, 30, 0.9, 0.95, saat);
        [523, 784, 1174].forEach((hz, i) => this.gendang(hz * 1.02, hz, 0.7 - i * 0.15, 0.1 / (i + 1), saat));
        this.sapuDerau(3800, 140, 0.8, 0.35, 0.5, 'lowpass', saat);
    }

    gong() {
        const saat = this.ctx.currentTime;
        [98, 147.4, 196.8, 271].forEach((hz, i) => this.gendang(hz * 1.01, hz, 2.8 - i * 0.4, 0.2 / (i + 1), saat));
    }

    /** Dipanggil tiap bingkai: menjadwalkan gendang, petikan, dan jangkrik sedikit ke depan. */
    iringi() {
        const kini = this.ctx.currentTime;
        const langkah = 60 / 116 / 2;
        if (!this.berikut || this.berikut < kini) {
            this.berikut = kini + 0.05;
        }
        while (this.berikut < kini + 0.25) {
            const [s, k] = [this.berikut, this.ketuk % 16];
            if ([0, 3, 6, 8, 11].includes(k)) {
                this.gendang(130, 66, 0.24, k % 8 === 0 ? 0.55 : 0.32, s, this.musik);
            }
            if ([2, 5, 10, 12, 14, 15].includes(k)) {
                this.sapuDerau(1500, 900, 0.06, 0.2, 2.5, 'bandpass', s, this.musik);
            }
            if (k % 2 === 0 ? Math.random() < 0.8 : Math.random() < 0.22) {
                this.letak = Math.max(0, Math.min(this.nada.length - 1, this.letak + [-2, -1, -1, 1, 1, 2][Math.floor(Math.random() * 6)]));
                this.bunyi(this.nada[k === 0 ? 2 : this.letak], 0.5, s, this.musik);
            }
            if (k === 4 || k === 13) {
                [0, 0.05, 0.1].forEach((j) => this.sapuDerau(4300, 4500, 0.035, 0.045, 18, 'bandpass', s + j, this.musik));
            }
            this.berikut += langkah;
            this.ketuk++;
        }
    }

    atur(nyala) {
        if (nyala) {
            this.ctx.resume();
        }
        this.utama.gain.setTargetAtTime(nyala ? 0.75 : 0, this.ctx.currentTime, 0.12);
    }
}

// ---------------------------------------------------------------- panggung
const IKON = {
    suara: 'M4 9V15H8L13 19V5L8 9Z M16.5 9Q18.5 12 16.5 15 M19 6.5Q22.5 12 19 17.5',
    bisu: 'M4 9V15H8L13 19V5L8 9Z M17 9.5L22 14.5M22 9.5L17 14.5',
    jeda: 'M9 5V19M15 5V19',
    main: 'M8 5L19 12L8 19Z',
};

// Jenis kejadian yang diakui browser sebagai izin untuk bersuara.
const SENTUHAN = ['click', 'touchend', 'keydown'];

export class Pertarungan {
    /**
     * @param {HTMLImageElement} gambar pemandangan berisi pesilat diam
     * @param {{ kosong: string, kendali?: boolean, langsung?: boolean, bersuara?: boolean, saatDiputar?: () => void, saatSuara?: (nyala: boolean) => void }} pilihan
     *        `kosong` alamat gambar tanpa pesilat, `langsung` bertarung tanpa menunggu tombol
     */
    constructor(gambar, { kosong, kendali = true, langsung = true, bersuara = false, saatDiputar = null, saatSuara = null }) {
        this.kosong = kosong;
        this.jalan = langsung;
        this.pernah = langsung;
        this.saatDiputar = saatDiputar;
        this.saatSuara = saatSuara;
        // Tanpa tombol berarti tidak bisa dimatikan, jadi jangan bersuara.
        this.bersuara = bersuara && kendali;
        this.terlihat = true;
        this.i = 0;
        this.t = 0;
        this.waktu = 0;
        this.lambat = 0;
        this.guncang = 0;
        // Kamera hanya bergerak di beranda: di sana pembungkusnya memotong yang keluar.
        this.kamera = kendali;
        this.zum = 1;
        this.fokus = [800, 700];
        this.henti = 0;
        this.hantu = [];
        this.jejak = null;
        this.percikan = [];

        this.kotak = document.createElement('div');
        this.kotak.dataset.laga = '';
        this.kotak.setAttribute('aria-hidden', 'true');
        // Di beranda pembungkusnya sudah memotong, dan di HP langitnya lebih tinggi dari gambarnya.
        this.kotak.style.cssText = `position:absolute;overflow:${kendali ? 'visible' : 'hidden'};pointer-events:none`;
        this.svg = buat('svg', { viewBox: `0 0 ${LEBAR} ${TINGGI}` });
        this.svg.style.cssText = 'position:absolute;display:block;overflow:visible';
        this.kotak.append(this.svg);
        this.alam = new Alam(buat, this.svg);
        this.dunia = buat('g', {}, this.svg);
        this.bayang = [0, 1].map(() => buat('ellipse', { cy: TANAH + 9, ry: 7, fill: '#050a20', opacity: 0.55 }, this.dunia));
        this.garisJejak = buat('path', { fill: 'none', stroke: WARNA.lampu, 'stroke-width': 9, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', opacity: 0 }, this.dunia);
        this.pesilat = [new Pesilat(this.dunia, 1), new Pesilat(this.dunia, -1)];
        this.efek = buat('g', { fill: 'none', 'stroke-linecap': 'round' }, this.dunia);
        this.kilas = buat('rect', { y: -TINGGI, width: LEBAR, height: TINGGI * 2, fill: '#ffe9c4', opacity: 0 }, this.svg);
        this.langit = buat('g', { fill: 'none', 'stroke-linecap': 'round' });
        this.svg.insertBefore(this.langit, this.dunia);
        this.kunang = Array.from({ length: 9 }, (_, i) => ({ el: buat('circle', { r: 2.6, fill: WARNA.lampu, opacity: 0 }, this.svg), x: 560 + i * 58, y: 700 + ((i * 47) % 150), f: i * 1.7 }));

        this.lukis(0, 0, ALUR[0], ALUR[0]);

        if (kendali) {
            this.buatKendali();
            this.sentuh = (e) => {
                if (!this.panel.contains(e.target)) {
                    this.aturSuara();
                }
            };
            SENTUHAN.forEach((j) => document.addEventListener(j, this.sentuh, true));
        }

        this.pengamat = new IntersectionObserver(([m]) => {
            this.terlihat = m.isIntersecting;
            this.aturSuara();
        });
        this.ukur = new ResizeObserver(() => this.tata());
        this.tampak = () => this.aturSuara();
        document.addEventListener('visibilitychange', this.tampak);
        this.pindah(gambar);
        this.bingkai = this.bingkai.bind(this);
        this.lalu = performance.now();
        this.nomor = requestAnimationFrame(this.bingkai);
    }

    /** Menempel ke elemen gambar lain tanpa mengulang pertarungan. */
    pindah(gambar) {
        this.gambar = gambar;
        gambar.after(this.kotak);
        if (this.panel) {
            gambar.parentNode.append(this.panel);
        }
        this.pengamat.disconnect();
        this.ukur.disconnect();
        this.pengamat.observe(gambar);
        this.ukur.observe(gambar);
        this.tata();
        // Ditukar setelah gambar kosong siap, supaya pesilat tidak sempat tampil dobel atau hilang.
        const ganti = new Image();
        this.kotak.style.visibility = gambar.src.endsWith(this.kosong.split('/').pop()) ? 'visible' : 'hidden';
        ganti.onload = () => {
            gambar.src = this.kosong;
            this.kotak.style.visibility = 'visible';
        };
        ganti.src = this.kosong;
    }

    /** Menyamakan letak dengan object-fit: cover dan object-position milik gambar. */
    tata() {
        const { offsetLeft: x, offsetTop: y, offsetWidth: w, offsetHeight: h } = this.gambar;
        if (!w || !h) {
            return;
        }
        const [px, py] = getComputedStyle(this.gambar).objectPosition.split(' ').map((v) => parseFloat(v) / 100);
        const skala = Math.max(w / LEBAR, h / TINGGI);
        this.letak = { skala, x: (w - LEBAR * skala) * px, y: (h - TINGGI * skala) * py };
        Object.assign(this.kotak.style, { left: `${x}px`, top: `${y}px`, width: `${w}px`, height: `${h}px` });
        Object.assign(this.svg.style, { width: `${LEBAR * skala}px`, height: `${TINGGI * skala}px`, left: `${(w - LEBAR * skala) * px}px`, top: `${(h - TINGGI * skala) * py}px` });
    }

    buatKendali() {
        this.panel = document.createElement('div');
        this.panel.style.cssText = 'position:absolute;left:20px;bottom:60px;z-index:3;display:flex;gap:8px';
        const tombol = (klik) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.style.cssText = 'display:flex;align-items:center;justify-content:center;gap:8px;font-size:16px;font-weight:700;font-family:inherit;white-space:nowrap;width:48px;height:48px;border:0;border-radius:24px;background:#0d1840;color:#ffffff;cursor:pointer;padding:0';
            b.addEventListener('click', klik);
            this.panel.append(b);

            return b;
        };
        this.tombolSuara = tombol(() => {
            // Suara yang masih ditahan browser dianggap mati, jadi klik ini menyalakannya.
            this.bersuara = !this.terdengar;
            this.saatSuara?.(this.bersuara);
            if (this.bersuara) {
                this.putar();
            }
            this.aturSuara();
            this.lukisKendali();
        });
        this.tombolJeda = tombol(() => {
            if (this.jalan) {
                this.jalan = false;
            } else {
                this.putar();
            }
            this.aturSuara();
            this.lukisKendali();
        });
        this.lukisKendali();
    }

    putar() {
        this.jalan = true;
        if (!this.pernah) {
            this.pernah = true;
            this.saatDiputar?.();
        }
    }

    lukisKendali() {
        const isi = (b, ikon, label) => {
            b.setAttribute('aria-label', label);
            b.title = label;
            b.innerHTML = `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${IKON[ikon]}"/></svg>`;
        };
        isi(this.tombolSuara, this.terdengar ? 'suara' : 'bisu', this.terdengar ? 'Matikan suara' : 'Nyalakan suara');
        isi(this.tombolJeda, this.jalan ? 'jeda' : 'main', this.jalan ? 'Jeda pertarungan' : this.pernah ? 'Lanjutkan pertarungan' : 'Putar animasi');
        // Belum pernah diputar: tulisannya ditampilkan supaya orang tahu ada animasi.
        this.tombolJeda.style.cssText = this.tombolJeda.style.cssText.replace(/width: [^;]+;/, `width: ${this.pernah ? '48px' : 'auto'};`).replace(/padding: [^;]+;/, `padding: ${this.pernah ? '0px' : '0px 20px 0px 14px'};`);
        // Ajakannya terang dan, di HP, naik supaya tidak menutupi pesilat.
        this.tombolJeda.style.background = this.pernah ? '#0d1840' : '#ffffff';
        this.tombolJeda.style.color = this.pernah ? '#ffffff' : '#0d1840';
        this.panel.style.bottom = this.pernah || window.innerWidth >= 768 ? '60px' : '172px';
        if (!this.pernah) {
            this.tombolJeda.append('Putar animasi');
        }
    }

    get hidup() {
        return this.jalan && this.terlihat && !document.hidden;
    }

    /** Suara diminta dan browser sudah mengizinkannya. */
    get terdengar() {
        return this.bersuara && this.suara?.ctx.state === 'running';
    }

    aturSuara() {
        if (this.bersuara && this.hidup && !this.suara) {
            this.suara = new Suara();
            this.suara.ctx.addEventListener('statechange', () => this.lukisKendali());
        }
        this.suara?.atur(this.bersuara && this.hidup);
    }

    kejadian(k) {
        if (!k) {
            return;
        }
        const bunyi = this.terdengar && this.suara;
        if (k.desir) {
            this.jejak = { siapa: k.desir[0], bagian: k.desir[1], titik: [], umur: 0 };
            bunyi && bunyi.desir();
        }
        if (k.kena) {
            const [siapa, bagian, kuat] = k.kena;
            const [x, y] = this.pesilat[siapa].titik[bagian];
            for (let i = 0; i < 9; i++) {
                const s = (i / 9) * Math.PI * 2 + 0.3;
                this.percikan.push({ jenis: 'kilat', x, y, dx: Math.cos(s), dy: Math.sin(s), kuat, umur: 0, lama: 260, el: buat('path', { stroke: i % 2 ? WARNA.lampu : '#ffffff', 'stroke-width': 4 + kuat * 2 }, this.efek) });
            }
            this.guncang = 7 * kuat;
            this.fokus = [x, y];
            // Berhenti sekejap di titik benturan, supaya pukulannya terasa berat.
            this.henti = 45 + 40 * kuat;
            bunyi && bunyi.kena(kuat);
        }
        [k.bayangan, k.bayangan2].forEach((h) => h && this.hantu.push({ siapa: h[0], sisa: h[1], jeda: 0 }));
        if (k.gelombang) {
            const [siapa, bagian, kuat] = k.gelombang;
            const [x, y] = this.pesilat[siapa].titik[bagian];
            this.percikan.push({ jenis: 'gelombang', x, y, kuat, umur: 0, lama: 620, el: buat('circle', { cx: x, cy: y, stroke: WARNA.lampu }, this.efek) });
            this.percikan.push({ jenis: 'tanah', x, y: TANAH + 10, kuat, umur: 0, lama: 760, el: buat('ellipse', { cx: x, cy: TANAH + 10, stroke: '#ffffff' }, this.efek) });
        }
        if (k.cakar) {
            const [x, y] = this.pesilat[k.cakar[0]].titik[k.cakar[1]];
            // Empat goresan, seperti cakaran harimau di lambang perguruan.
            for (let i = 0; i < 4; i++) {
                const pendek = Math.abs(i - 1.5) * 18;
                const [ax, ay] = [x + (i - 1.5) * 46 + 78, y - 138 + pendek];
                const [ux, uy] = [-150, 262 - pendek * 2];
                // Sabit tipis: runcing di kedua ujung, gemuk di sepertiga atas.
                const sabit = (g) => `M0 0Q${f1(ux * 0.3 + g)} ${f1(uy * 0.42 + g * 0.6)} ${f1(ux)} ${f1(uy)}Q${f1(ux * 0.3 - g)} ${f1(uy * 0.36 - g * 0.6)} 0 0Z`;
                [[WARNA.ikat, 30], ['#fff3d6', 13]].forEach(([fill, tebal]) => {
                    this.percikan.push({ jenis: 'cakar', ax, ay, jeda: i * 38, umur: 0, lama: 760, el: buat('path', { d: sabit(tebal), fill, opacity: 0 }, this.efek) });
                });
            }
            this.terang = 0.42;
            bunyi && bunyi.dentum();
        }
        if (k.cipratan) {
            this.alam.riakkan(this.fokus[0], 838, 1.5);
            for (let i = 0; i < 22; i++) {
                const sisi = i % 2 ? 1 : -1;
                this.percikan.push({ jenis: 'air', x: this.fokus[0] + sisi * (20 + i * 7), y: TANAH - 34, dx: sisi * (0.05 + (i % 5) * 0.035), dy: -0.42 - (i % 7) * 0.055, umur: 0, lama: 900 + (i % 4) * 120, el: buat('circle', { r: 2.5 + (i % 3) * 1.4, fill: i % 3 ? '#eef2ff' : WARNA.lampu }, this.efek) });
            }
        }
        if (k.burung) {
            for (let i = 0; i < 8; i++) {
                this.percikan.push({ jenis: 'burung', x: 1010 - i * 34, y: 640 - (i % 3) * 26, dx: -0.14 - (i % 4) * 0.035, dy: -0.12 - (i % 3) * 0.03, f: i, umur: -i * 70, lama: 3000, el: buat('path', { stroke: WARNA.tubuh, 'stroke-width': 4, opacity: 0 }, this.langit) });
            }
        }
        if (k.lampion) {
            for (let i = 0; i < 12; i++) {
                const el = buat('g', { opacity: 0 }, this.langit);
                buat('circle', { r: 30, fill: WARNA.lampu, opacity: 0.2 }, el);
                buat('path', { d: LAMPION, fill: i % 3 ? WARNA.lampu : WARNA.ikat }, el);
                this.percikan.push({ jenis: 'lampion', x: 520 + ((i * 197) % 880), y: 850, f: i * 1.3, umur: -i * 210, lama: 7600, el });
            }
        }
        if (k.debu2) {
            this.kejadian({ debu: k.debu2 });
        }
        if (k.debu) {
            const [siapa, kuat] = k.debu;
            const [x, y] = this.pesilat[siapa].titik.tanah;
            for (let i = 0; i < 7; i++) {
                this.percikan.push({ jenis: 'debu', x: x + (i - 3) * 9, y, dx: (i - 3) * 0.5, dy: -0.35 - (i % 3) * 0.2, kuat, umur: 0, lama: 520, el: buat('circle', { fill: WARNA.debu }, this.efek) });
            }
            bunyi && bunyi.debu(kuat);
        }
        if (k.lambat) {
            this.lambat = k.lambat;
            this.lamaLambat = k.lambat;
        }
        if (k.gong && bunyi) {
            bunyi.gong();
        }
    }

    bingkai(kini) {
        const nyata = Math.min(50, kini - this.lalu);
        this.lalu = kini;
        if (this.hidup) {
            this.maju(nyata);
            if (this.terdengar) {
                this.suara.iringi();
            }
        }
        this.nomor = requestAnimationFrame(this.bingkai);
    }

    maju(nyata) {
        // Gerak melambat sebentar tepat saat tendangan terbang mengenai tangkisan.
        const dt = this.henti > 0 ? 0 : this.lambat > 0 ? nyata * 0.16 : nyata;
        this.lambat = this.henti > 0 ? this.lambat : Math.max(0, this.lambat - nyata);
        this.henti = Math.max(0, this.henti - nyata);
        this.waktu += nyata;
        this.t += dt;

        let kini = ALUR[(this.i + 1) % ALUR.length];
        while (this.t >= kini[0]) {
            this.t -= kini[0];
            this.i = (this.i + 1) % ALUR.length;
            this.lukis(1, nyata, ALUR[this.i], ALUR[this.i]);
            this.kejadian(kini[7]);
            kini = ALUR[(this.i + 1) % ALUR.length];
            this.kejadian(kini[6]);
        }
        this.lukis(kini[1](this.t / kini[0]), nyata, ALUR[this.i], kini);
        this.alam.lukis(this.lambat > 0 ? nyata * 0.3 : nyata);
        this.lukisEfek(dt);
        this.lukisHantu(dt);
        this.lukisKamera(nyata);
    }

    lukis(t, dt, dari, ke) {
        [2, 4].forEach((k, n) => {
            const p = {};
            for (const kunci in dari[k]) {
                p[kunci] = campur(dari[k][kunci], ke[k][kunci], t);
            }
            const x = campur(dari[k + 1], ke[k + 1], t);
            this.pesilat[n].gambar(p, x, this.waktu, dt);
            this.bayang[n].setAttribute('cx', f1(x));
            this.bayang[n].setAttribute('rx', f1(Math.max(30, 62 - Math.max(0, p.hy - 80) * 0.5)));
        });
    }

    /** Bayangan jingga yang tertinggal di belakang gerak cepat. */
    lukisHantu(dt) {
        this.hantu = this.hantu.filter((h) => {
            h.sisa -= dt;
            h.jeda -= dt;
            if (h.jeda <= 0 && dt > 0) {
                h.jeda = 48;
                const el = this.pesilat[h.siapa].g.cloneNode(true);
                [...el.children].forEach((c) => (c.tagName === 'circle' ? c.setAttribute('fill', WARNA.ikat) : c.setAttribute('stroke', WARNA.ikat)));
                this.dunia.insertBefore(el, this.pesilat[0].g);
                this.percikan.push({ jenis: 'hantu', umur: 0, lama: 260, el });
            }

            return h.sisa > 0;
        });
    }

    /** Mendekat ke titik benturan selama gerak lambat, lalu mundur pelan. */
    lukisKamera(nyata) {
        this.terang = Math.max(0, (this.terang ?? 0) - nyata / 520);
        this.kilas.setAttribute('opacity', this.terang.toFixed(2));

        if (!this.kamera || !this.letak) {
            return;
        }

        const tuju = this.lambat > 0 && this.lamaLambat > 300 ? (this.gambar.offsetWidth < 768 ? 1.1 : 1.24) : 1;
        this.zum += (tuju - this.zum) * Math.min(1, nyata / (tuju > 1 ? 110 : 340));

        const diam = this.zum < 1.004;
        const { skala, x, y } = this.letak;
        const g = diam ? 0 : this.guncang * skala;
        const gerak = diam ? '' : `translate(${f1(Math.sin(this.waktu * 0.11) * g)}px,${f1(Math.cos(this.waktu * 0.13) * g)}px) scale(${this.zum.toFixed(4)})`;

        [this.gambar, this.kotak].forEach((el) => {
            el.style.transform = gerak;
            el.style.transformOrigin = `${f1(x + this.fokus[0] * skala)}px ${f1(y + this.fokus[1] * skala)}px`;
        });
    }

    lukisEfek(dt) {
        if (this.jejak) {
            const j = this.jejak;
            j.umur += dt;
            j.titik.push(this.pesilat[j.siapa].titik[j.bagian]);
            if (j.titik.length > 11) {
                j.titik.shift();
            }
            this.garisJejak.setAttribute('d', `M${j.titik.map(([x, y]) => `${f1(x)} ${f1(y)}`).join('L')}`);
            this.garisJejak.setAttribute('opacity', f1(Math.max(0, 0.75 - j.umur / 360)));
            if (j.umur > 280) {
                this.jejak = null;
                this.garisJejak.setAttribute('opacity', 0);
            }
        }

        this.percikan = this.percikan.filter((p) => {
            p.umur += dt;
            const t = Math.max(0, p.umur / p.lama);
            if (t >= 1) {
                p.el.remove();

                return false;
            }
            if (p.jenis === 'kilat') {
                const [a, b] = [8 + t * 34 * p.kuat, 16 + CEPAT(t) * 52 * p.kuat];
                p.el.setAttribute('d', `M${f1(p.x + p.dx * a)} ${f1(p.y + p.dy * a)}L${f1(p.x + p.dx * b)} ${f1(p.y + p.dy * b)}`);
                p.el.setAttribute('opacity', f1(1 - t));
            } else if (p.jenis === 'hantu') {
                p.el.setAttribute('opacity', (0.45 * (1 - t)).toFixed(2));
            } else if (p.jenis === 'gelombang' || p.jenis === 'tanah') {
                const r = CEPAT(t) * 250 * p.kuat;
                p.el.setAttribute(p.jenis === 'tanah' ? 'rx' : 'r', f1(p.jenis === 'tanah' ? r * 1.5 : r));
                if (p.jenis === 'tanah') {
                    p.el.setAttribute('ry', f1(r * 0.12));
                }
                p.el.setAttribute('stroke-width', f1(16 * (1 - t) * p.kuat + 0.5));
                p.el.setAttribute('opacity', (0.85 * (1 - t)).toFixed(2));
            } else if (p.jenis === 'cakar') {
                const g = Math.min(1, Math.max(0, (p.umur - p.jeda) / 130));
                p.el.setAttribute('transform', `translate(${f1(p.ax)} ${f1(p.ay)}) scale(${CEPAT(g).toFixed(3)})`);
                p.el.setAttribute('opacity', g > 0 ? Math.min(1, (1 - t) * 1.8).toFixed(2) : 0);
            } else if (p.jenis === 'air') {
                p.el.setAttribute('cx', f1(p.x + p.dx * p.umur));
                p.el.setAttribute('cy', f1(Math.min(TANAH + 6, p.y + p.dy * p.umur + 0.00092 * p.umur * p.umur)));
                p.el.setAttribute('opacity', (0.9 * (1 - t)).toFixed(2));
            } else if (p.jenis === 'burung') {
                const u = Math.max(0, p.umur);
                p.el.setAttribute('d', SAYAP(Math.sin(u / 52 + p.f) * 11));
                p.el.setAttribute('transform', `translate(${f1(p.x + p.dx * u)} ${f1(p.y + p.dy * u)}) scale(${f1(1.25 - t * 0.5)})`);
                p.el.setAttribute('opacity', u ? Math.min(1, (1 - t) * 3).toFixed(2) : 0);
            } else if (p.jenis === 'lampion') {
                p.el.setAttribute('transform', `translate(${f1(p.x + Math.sin(p.umur / 900 + p.f) * 22)} ${f1(p.y - t * 720)}) scale(${f1(1.5 - t * 0.7)})`);
                p.el.setAttribute('opacity', Math.min(1, t * 9, (1 - t) * 4).toFixed(2));
            } else {
                p.el.setAttribute('cx', f1(p.x + p.dx * p.umur * 0.13));
                p.el.setAttribute('cy', f1(p.y + p.dy * p.umur * 0.07));
                p.el.setAttribute('r', f1((3 + t * 11) * p.kuat));
                p.el.setAttribute('opacity', (0.5 * (1 - t)).toFixed(2));
            }

            return true;
        });

        this.guncang *= 0.86;
        const g = this.guncang > 0.3 ? this.guncang : 0;
        this.dunia.setAttribute('transform', `translate(${f1(Math.sin(this.waktu * 0.09) * g)} ${f1(Math.cos(this.waktu * 0.12) * g * 0.6)})`);

        this.kunang.forEach(({ el, x, y, f }) => {
            const w = this.waktu / 1000;
            el.setAttribute('cx', f1(x + Math.sin(w * 0.5 + f) * 34));
            el.setAttribute('cy', f1(y + Math.cos(w * 0.7 + f * 1.3) * 22));
            el.setAttribute('opacity', Math.max(0, Math.sin(w * 1.6 + f * 2)).toFixed(2));
        });
    }

    hentikan() {
        cancelAnimationFrame(this.nomor);
        this.pengamat.disconnect();
        this.ukur.disconnect();
        document.removeEventListener('visibilitychange', this.tampak);
        SENTUHAN.forEach((j) => document.removeEventListener(j, this.sentuh, true));
        this.suara?.ctx.close();
        this.kotak.remove();
        this.panel?.remove();
        this.gambar.style.transform = '';
    }
}
