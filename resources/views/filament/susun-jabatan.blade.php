<x-filament-panels::page>
    @if ($semuaPeriode->isEmpty())
        <div class="susun-kosong">
            <p>Belum ada masa kepengurusan. Buat dulu, baru susun jabatannya.</p>
            <x-filament::button tag="a" :href="App\Filament\Resources\Periode\PeriodeResource::getUrl()">Buka Masa jabatan</x-filament::button>
        </div>
    @else
        <div class="susun-semua" x-data="{ daftar: false }" :class="{ 'susun-daftar': daftar }">
        <div class="susun-atas">
            <p class="susun-hp" x-show="! daftar">Geser kotak dengan satu jari, perbesar dengan dua jari. Ketuk kotaknya untuk mengubah isinya.</p>
            <p class="susun-hp" x-show="daftar" x-cloak>Ketuk kotaknya untuk mengganti orang atau haknya.</p>
            <p class="susun-pc">Geser kotak ke mana saja, klik untuk mengubah isinya. Bulatan <strong>+</strong> diklik untuk menambah bawahan, atau ditarik ke kotak lain untuk menyambungkan.</p>
            @if ($semuaPeriode->count() > 1)
                <label>Masa kepengurusan
                    <select wire:model.live="periode">
                        @foreach ($semuaPeriode as $p)<option value="{{ $p->id }}">{{ $p->nama }}{{ $p->aktif ? ' (aktif)' : '' }}</option>@endforeach
                    </select>
                </label>
            @endif
            <div class="susun-hp susun-pilih" role="group" aria-label="Bentuk tampilan">
                <button type="button" x-on:click="daftar = false" :aria-pressed="! daftar" aria-pressed="true">Bagan</button>
                <button type="button" x-on:click="daftar = true" :aria-pressed="daftar" aria-pressed="false">Daftar</button>
            </div>
        </div>

        <div class="kanvas" wire:ignore.self :class="{ 'kanvas-penuh': penuh }" x-on:keydown.escape="if (penuh) aturPenuh()" x-data="kanvasBagan(@js((object) $letak))" x-on:bagan-berubah.window="terima($event.detail.letak)" x-on:keydown.ctrl.z.window="if (! $event.target.closest('input, select, textarea, [role=dialog]')) { $event.preventDefault(); urungkan() }">
            <div class="kanvas-alat" wire:ignore>
                <button type="button" x-on:click="perbesar(1 / 1.2)" aria-label="Perkecil"><x-filament::icon icon="heroicon-o-minus" /></button>
                <output x-text="Math.round(skala * 100) + '%'">100%</output>
                <button type="button" x-on:click="perbesar(1.2)" aria-label="Perbesar"><x-filament::icon icon="heroicon-o-plus" /></button>
                <button type="button" x-on:click="paskan()">Lihat semua</button>
                <button type="button" x-on:click="aturPenuh()" :aria-pressed="penuh" x-text="penuh ? 'Kecilkan' : 'Layar penuh'">Layar penuh</button>
                <button type="button" x-on:click="urungkan()" :disabled="riwayat.length === 0">Urungkan</button>
                <button type="button" x-on:click="rapikan()">Rapikan</button>
                <label><input type="checkbox" x-model="ikut"> Bawahan ikut</label>
                <button type="button" class="kanvas-utama" wire:click="mountAction('tambah')">Tambah kotak</button>
            </div>
            <div class="kanvas-bidang" x-ref="bidang" x-on:pointerdown="mulaiGulir($event)" x-on:wheel="roda($event)" x-on:touchstart="cubitMulai($event)" x-on:touchmove="cubitGerak($event)" x-on:touchend="cubitSelesai($event)" x-on:touchcancel="cubitSelesai($event)" :class="{ 'kanvas-gulir': gulir }">
                <div class="kanvas-isi" :style="`transform: translate(${geserX}px, ${geserY}px) scale(${skala})`">
                    <svg aria-hidden="true" width="1" height="1">
                        <path class="kanvas-garis" d="{{ App\Support\TataBagan::garis($letak) }}" :d="garis()" />
                        <path class="kanvas-bantu" :d="bantu" />
                        <path class="kanvas-sambung" :d="sambung ? jalurSambung() : ''" />
                    </svg>
                    @foreach ($bagan as $j)
                        @include('filament.kanvas-kotak', ['j' => $j, 'tingkat' => 0])
                    @endforeach
                </div>
                @if ($bagan->isEmpty())<p class="kanvas-hampa">Belum ada jabatan. Tekan Tambah kotak untuk mulai.</p>@endif
            </div>
        </div>

        <div class="susun-hp susun-isi-daftar">
            <ul class="susun">
                @foreach ($bagan as $j)
                    @include('filament.susun-kotak', ['j' => $j, 'tingkat' => 0, 'sejajar' => $bagan])
                @endforeach
            </ul>
            <div style="margin-top: 1rem"><x-filament::button color="gray" wire:click="mountAction('tambah')">Tambah jabatan paling atas</x-filament::button></div>
        </div>
        </div>
    @endif
</x-filament-panels::page>

@script
<script>
    const L = {{ App\Support\TataBagan::LEBAR }}, T = {{ App\Support\TataBagan::TINGGI }};

    Alpine.data('kanvasBagan', (awal) => ({
        kotak: {}, skala: 1, geserX: 0, geserY: 0, ikut: true, gulir: false,
        bawa: null, sambung: null, bantu: '', riwayat: [], barusGeser: false, penuh: false, cubit: null,

        init() {
            this.kotak = awal;
            this.$nextTick(() => this.paskan(true));
        },

        // Kabar dari server: ada kotak baru, terhapus, tersambung, atau dirapikan.
        terima(letak) {
            const lama = Object.keys(this.kotak).length;
            this.kotak = letak;
            if (lama === 0) this.$nextTick(() => this.paskan());
        },

        garis() {
            let d = '';
            for (const k of Object.values(this.kotak)) {
                const a = this.kotak[k.induk];
                if (! a) continue;
                const kanan = k.x >= a.x + L;
                if ((k.dampingi || k.y < a.y + T) && (kanan || k.x + L <= a.x)) {
                    const dari = a.x + (kanan ? L : 0), ke = k.x + (kanan ? 0 : L);
                    d += `M${dari} ${a.y + T / 2}H${(dari + ke) / 2}V${k.y + T / 2}H${ke}`;
                    continue;
                }
                d += `M${a.x + L / 2} ${a.y + T}V${(a.y + T + k.y) / 2}H${k.x + L / 2}V${k.y}`;
            }
            return d;
        },

        gaya(id) {
            const k = this.kotak[id];
            return k ? `left: ${k.x}px; top: ${k.y}px` : 'display: none';
        },

        titik(e) {
            const r = this.$refs.bidang.getBoundingClientRect();
            return { x: (e.clientX - r.left - this.geserX) / this.skala, y: (e.clientY - r.top - this.geserY) / this.skala };
        },

        keturunan(id) {
            return Object.keys(this.kotak).filter((k) => String(this.kotak[k].induk) === String(id)).flatMap((k) => [k, ...this.keturunan(k)]);
        },

        // Satu tempat untuk semua gerakan jari dan tetikus.
        ikuti(e, gerak, lepas, tepi = false) {
            let akhirnya = e, jalan = 0;
            const jari = e.pointerId;
            const geser = (g) => {
                if (g.pointerId !== jari || this.cubit) return;
                akhirnya = g;
                gerak(g);
            };
            // Kotak yang dibawa ke tepi ikut menggulirkan kanvasnya.
            const dorong = () => {
                const r = this.$refs.bidang.getBoundingClientRect(), batas = 36;
                const arah = (p, a, b, mulai) => (p < a + batas && p < mulai - 10 ? 1 : p > b - batas && p > mulai + 10 ? -1 : 0);
                const dx = arah(akhirnya.clientX, r.left, r.right, e.clientX), dy = arah(akhirnya.clientY, r.top, r.bottom, e.clientY);
                if ((dx || dy) && ! this.cubit && (this.bawa !== null || this.sambung)) {
                    this.geserX += dx * 5;
                    this.geserY += dy * 5;
                    gerak(akhirnya);
                }
                jalan = requestAnimationFrame(dorong);
            };
            if (tepi) jalan = requestAnimationFrame(dorong);
            const selesai = (akhir) => {
                if (akhir.pointerId !== jari) return;
                cancelAnimationFrame(jalan);
                window.removeEventListener('pointermove', geser);
                window.removeEventListener('pointerup', selesai);
                window.removeEventListener('pointercancel', selesai);
                lepas(akhir);
            };
            window.addEventListener('pointermove', geser);
            window.addEventListener('pointerup', selesai);
            window.addEventListener('pointercancel', selesai);
        },

        potret() {
            return Object.fromEntries(Object.entries(this.kotak).map(([id, k]) => [id, { x: k.x, y: k.y }]));
        },

        ingat(potret) {
            this.riwayat = [...this.riwayat.slice(-29), potret];
        },

        simpan() {
            this.$wire.simpanLetak(this.potret());
        },

        mulaiGeser(e, id) {
            if (e.button !== 0) return;
            e.stopPropagation();
            const asal = this.titik(e), sebelum = this.potret();
            const ikutan = [String(id), ...(this.ikut ? this.keturunan(id) : [])];
            const lain = Object.keys(this.kotak).filter((k) => ! ikutan.includes(k));

            this.ikuti(e, (g) => {
                const t = this.titik(g);
                if (this.bawa === null && Math.hypot(t.x - asal.x, t.y - asal.y) * this.skala < (e.pointerType === 'touch' ? 10 : 5)) return;
                this.bawa = id;
                let x = Math.round((sebelum[id].x + t.x - asal.x) / 10) * 10, y = Math.round((sebelum[id].y + t.y - asal.y) / 10) * 10;
                this.bantu = '';

                // Menempel lurus dengan kotak lain kalau sudah dekat.
                const dekat = 9 / this.skala, bebas = { x: sebelum[id].x + t.x - asal.x, y: sebelum[id].y + t.y - asal.y };
                const lurusX = lain.find((k) => Math.abs(this.kotak[k].x - bebas.x) < dekat), lurusY = lain.find((k) => Math.abs(this.kotak[k].y - bebas.y) < dekat);
                if (lurusX) { x = this.kotak[lurusX].x; this.bantu += `M${x + L / 2} ${Math.min(y, this.kotak[lurusX].y) - 30}V${Math.max(y, this.kotak[lurusX].y) + T + 30}`; }
                if (lurusY) { y = this.kotak[lurusY].y; this.bantu += `M${Math.min(x, this.kotak[lurusY].x) - 30} ${y + T / 2}H${Math.max(x, this.kotak[lurusY].x) + L + 30}`; }

                for (const k of ikutan) {
                    this.kotak[k].x = sebelum[k].x + x - sebelum[id].x;
                    this.kotak[k].y = sebelum[k].y + y - sebelum[id].y;
                }
            }, () => {
                this.bantu = '';
                if (this.bawa === null) return;
                this.bawa = null;
                // Klik yang menyusul sesudah menggeser bukan niat membuka isinya.
                this.barusGeser = true;
                setTimeout(() => (this.barusGeser = false), 50);
                this.ingat(sebelum);
                this.simpan();
            }, true);
        },

        buka(id) {
            if (! this.barusGeser) this.$wire.mountAction('ubah', { id });
        },

        tombol(e, id) {
            const arah = { ArrowLeft: [-10, 0], ArrowRight: [10, 0], ArrowUp: [0, -10], ArrowDown: [0, 10] }[e.key];
            if (! arah) return;
            e.preventDefault();
            this.ingat(this.potret());
            for (const k of [String(id), ...(this.ikut ? this.keturunan(id) : [])]) {
                this.kotak[k].x += arah[0];
                this.kotak[k].y += arah[1];
            }
            clearTimeout(this.tunda);
            this.tunda = setTimeout(() => this.simpan(), 500);
        },

        mulaiSambung(e, id) {
            if (e.button !== 0) return;
            e.stopPropagation();
            const asal = this.titik(e);

            this.ikuti(e, (g) => {
                const t = this.titik(g);
                if (! this.sambung && Math.hypot(t.x - asal.x, t.y - asal.y) * this.skala < 5) return;
                const tuju = Object.keys(this.kotak).find((k) => k !== String(id) && t.x > this.kotak[k].x && t.x < this.kotak[k].x + L && t.y > this.kotak[k].y && t.y < this.kotak[k].y + T);
                this.sambung = { id, ...t, tuju: tuju ?? null };
            }, (akhir) => {
                const s = this.sambung;
                this.sambung = null;
                if (! s) return;
                this.barusGeser = true;
                setTimeout(() => (this.barusGeser = false), 50);
                if (s.tuju && ! this.cubit && akhir.type === 'pointerup') this.$wire.pindah(Number(s.tuju), id);
            }, true);
        },

        jalurSambung() {
            const a = this.kotak[this.sambung.id];
            return `M${a.x + L / 2} ${a.y + T}L${this.sambung.x} ${this.sambung.y}`;
        },

        tambah(id) {
            if (! this.barusGeser) this.$wire.mountAction('tambah', { atasan: id });
        },

        mulaiGulir(e) {
            if (e.button > 1) return;
            const asal = { x: e.clientX - this.geserX, y: e.clientY - this.geserY };
            this.gulir = true;
            this.ikuti(e, (g) => { this.geserX = g.clientX - asal.x; this.geserY = g.clientY - asal.y; }, () => (this.gulir = false));
        },

        // Dua jari: memperbesar sekaligus menggeser kanvasnya.
        ukurCubit(e) {
            const [a, b] = e.touches, r = this.$refs.bidang.getBoundingClientRect();
            return { x: (a.clientX + b.clientX) / 2 - r.left, y: (a.clientY + b.clientY) / 2 - r.top, jarak: Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY) };
        },

        cubitMulai(e) {
            if (e.touches.length === 2) this.cubit = this.ukurCubit(e);
        },

        cubitGerak(e) {
            if (! this.cubit || e.touches.length !== 2) return;
            const baru = this.ukurCubit(e);
            this.geserX += baru.x - this.cubit.x;
            this.geserY += baru.y - this.cubit.y;
            this.perbesar(baru.jarak / this.cubit.jarak, baru.x, baru.y);
            this.cubit = baru;
        },

        cubitSelesai(e) {
            if (! this.cubit || e.touches.length > 0) return;
            this.barusGeser = true;
            setTimeout(() => { this.barusGeser = false; this.cubit = null; }, 50);
        },

        aturPenuh() {
            this.penuh = ! this.penuh;
            document.documentElement.style.overflow = this.penuh ? 'hidden' : '';
            this.$nextTick(() => this.paskan(true));
        },

        destroy() {
            document.documentElement.style.overflow = '';
        },

        // Ctrl dan roda memperbesar. Roda saja tetap menggulir halaman.
        roda(e) {
            if (! e.ctrlKey && ! e.metaKey) return;
            e.preventDefault();
            const r = this.$refs.bidang.getBoundingClientRect();
            this.perbesar(Math.exp(-e.deltaY / 400), e.clientX - r.left, e.clientY - r.top);
        },

        perbesar(kali, x = this.$refs.bidang.clientWidth / 2, y = this.$refs.bidang.clientHeight / 2) {
            const baru = Math.min(2, Math.max(0.25, this.skala * kali));
            this.geserX = x - (x - this.geserX) * baru / this.skala;
            this.geserY = y - (y - this.geserY) * baru / this.skala;
            this.skala = baru;
        },

        // Saat dibuka di HP tulisannya dijaga tetap terbaca, mulai dari kotak teratas.
        paskan(awal = false) {
            const k = Object.values(this.kotak), b = this.$refs.bidang;
            if (! k.length || ! b.clientWidth) return;
            const x1 = Math.min(...k.map((s) => s.x)), y1 = Math.min(...k.map((s) => s.y));
            const w = Math.max(...k.map((s) => s.x)) + L - x1, h = Math.max(...k.map((s) => s.y)) + T + 24 - y1;
            this.skala = Math.min(1, (b.clientWidth - 48) / w, (b.clientHeight - 48) / h);
            const terbaca = awal && b.clientWidth < 700 && this.skala < 0.75;
            if (terbaca) this.skala = 0.75;
            const tengah = terbaca ? k.find((s) => s.y === y1).x + L / 2 : x1 + w / 2;
            this.geserX = b.clientWidth / 2 - tengah * this.skala;
            this.geserY = Math.max(24, (b.clientHeight - h * this.skala) / 2) - y1 * this.skala;
        },

        urungkan() {
            const lama = this.riwayat.pop();
            if (! lama) return;
            for (const [id, k] of Object.entries(lama)) if (this.kotak[id]) Object.assign(this.kotak[id], k);
            this.simpan();
        },

        async rapikan() {
            this.ingat(this.potret());
            await this.$wire.rapikan();
            this.$nextTick(() => this.paskan(true));
        },
    }));
</script>
@endscript
