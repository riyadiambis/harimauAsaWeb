<x-filament-panels::page>
    @if ($daftarRanting === [])
        <p class="rounded-kartu bg-surface p-6 text-isi">Kamu belum terikat ranting mana pun. Minta pengurus mengisi rantingmu.</p>
    @else
        <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)]">
            <div class="flex flex-col gap-4">
                @if (count($daftarRanting) > 1)
                    <label class="flex flex-col gap-2 font-bold">Latihan di ranting
                        <select wire:model.live="ranting" class="min-h-13 w-full rounded-kontrol border border-line-kontrol bg-surface px-4 font-semibold">
                            @foreach ($daftarRanting as $id => $nama)<option value="{{ $id }}">{{ $nama }}</option>@endforeach
                        </select>
                    </label>
                @else
                    <p class="font-bold">Latihan di ranting {{ reset($daftarRanting) }}, {{ today()->translatedFormat('l, j F Y') }}</p>
                @endif

                <div wire:ignore x-data="pindaiHadir('{{ Vite::asset('resources/js/pindai.js') }}')" x-on:livewire:navigating.window="matikan()" class="flex flex-col gap-3">
                    <div class="pindai-layar" :data-hasil="hasil?.hasil">
                        <video x-ref="video" playsinline muted aria-label="Gambar dari kamera" x-show="nyala"></video>
                        <span x-show="nyala" class="pindai-bidik" aria-hidden="true"></span>
                        <div x-show="!nyala" class="grid h-full place-items-center p-6 text-center text-surface">
                            <p x-text="galat || (menyiapkan ? 'Menyalakan kamera' : 'Kamera memindai terus. Arahkan ke QR satu per satu.')" class="max-w-[22rem] text-isi font-semibold"></p>
                        </div>
                        <div class="pindai-hasil" role="status" aria-live="assertive" x-show="hasil" x-transition.opacity.duration.150ms>
                            <span class="block text-[24px] leading-tight font-bold" x-text="hasil?.nama"></span>
                            <span class="block font-semibold" x-text="hasil?.ket || (hasil?.hasil === 'baru' ? 'Hadir' : '')"></span>
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <button type="button" class="tombol-pindai grow" x-on:click="nyala ? matikan() : hidupkan()" x-text="nyala ? 'Matikan kamera' : 'Nyalakan kamera'">Nyalakan kamera</button>
                        <button type="button" class="tombol-pindai tombol-pindai-terang" x-show="nyala && punyaSenter" x-cloak x-on:click="gantiSenter()" :aria-pressed="senter" x-text="senter ? 'Matikan senter' : 'Senter'"></button>
                    </div>
                </div>
            </div>

            <div class="flex flex-col gap-6">
                <section aria-labelledby="judul-hadir" class="rounded-kartu bg-surface p-6">
                    <h2 id="judul-hadir" class="font-judul text-[26px] leading-tight font-bold">Hadir hari ini: {{ $hadir->count() }}</h2>
                    @if ($hadir->isEmpty())
                        <p class="mt-2 text-isi">Belum ada. Yang dipindai muncul di sini.</p>
                    @else
                        <ul class="mt-2 max-h-[26rem] overflow-y-auto" tabindex="0" aria-label="Yang sudah hadir">
                            @foreach ($hadir as $m)
                                <li wire:key="hadir-{{ $m->id }}" class="flex min-h-14 items-center justify-between gap-3 border-line not-last:border-b">
                                    <span class="min-w-0"><span class="block font-bold">{{ $m->user->nama }}</span>@if ($ket = implode(', ', array_filter([$m->ranting_id !== (int) $ranting ? 'Tamu'.($m->ranting ? ' dari '.$m->ranting->nama : '') : null, ($c = $cara->get($m->id)) !== 'qr' ? (App\Models\Kehadiran::CARA[$c] ?? null) : null])))<span class="block text-label text-ink-muted">{{ $ket }}</span>@endif</span>
                                    <button type="button" wire:click="batalkan({{ $m->id }})" class="min-h-12 flex-none cursor-pointer px-2 font-bold underline underline-offset-4" aria-label="Batalkan hadir {{ $m->user->nama }}">Batalkan</button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                @if ($belum->isNotEmpty())
                    <section aria-labelledby="judul-belum" class="rounded-kartu bg-surface p-6">
                        <h2 id="judul-belum" class="font-judul text-[26px] leading-tight font-bold">Belum dipindai: {{ $belum->count() }}</h2>
                        <p class="mt-1 text-isi">Tidak bawa HP? Tekan Hadir di namanya.</p>
                        <ul class="mt-2">
                            @foreach ($belum as ['orang' => $m, 'catatan' => $c])
                                <li wire:key="belum-{{ $m->id }}" class="flex min-h-14 items-center justify-between gap-3 border-line py-1.5 not-last:border-b">
                                    <span class="min-w-0"><span class="block font-bold">{{ $m->user->nama }}</span>@if ($c)<span class="block text-label text-ink-muted">{{ $c }}</span>@endif</span>
                                    <button type="button" wire:click="tandai({{ $m->id }})" class="tombol-pindai tombol-pindai-kecil" aria-label="Tandai {{ $m->user->nama }} hadir">Hadir</button>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>
        </div>
    @endif
</x-filament-panels::page>

@script
<script>
    Alpine.data('pindaiHadir', (alamat) => ({
        nyala: false, menyiapkan: false, galat: '', hasil: null, senter: false, punyaSenter: false,
        kamera: null, jam: null, suara: null, layar: null,

        // Sesudah pernah diizinkan, kameranya menyala sendiri.
        async init() {
            const izin = await navigator.permissions?.query({ name: 'camera' }).catch(() => null);
            if (izin?.state === 'granted' && !this.nyala && !this.menyiapkan) this.hidupkan();
        },

        async hidupkan() {
            this.galat = '';
            this.menyiapkan = true;
            // Suara harus dibuka saat tombolnya ditekan, kalau tidak browser menahannya.
            this.suara ??= new (window.AudioContext ?? window.webkitAudioContext)();

            try {
                await import(alamat);
                this.kamera = await window.pindaiQR(this.$refs.video, (isi) => this.terbaca(isi));
                this.punyaSenter = this.kamera.punyaSenter;
                this.nyala = true;
                this.layar = await navigator.wakeLock?.request('screen').catch(() => null);
            } catch (e) {
                this.galat = {
                    NotAllowedError: 'Izin kamera ditolak. Buka pengaturan situs di browser, izinkan Kamera, lalu coba lagi.',
                    NotFoundError: 'Perangkat ini tidak punya kamera.',
                    NotReadableError: 'Kameranya sedang dipakai aplikasi lain. Tutup dulu aplikasinya.',
                }[e?.name] ?? 'Kamera tidak bisa dinyalakan. Muat ulang halaman ini, lalu coba lagi.';
            }

            this.menyiapkan = false;
        },

        async terbaca(isi) {
            let hasil;

            try {
                hasil = await this.$wire.catat(isi);
            } catch {
                hasil = { hasil: 'gagal', nama: 'Tidak tersimpan', ket: 'Periksa internetmu, lalu pindai lagi' };
            }

            clearTimeout(this.jam);
            this.hasil = hasil;
            try { this.suara.resume(); this.bunyi(hasil.hasil); } catch {}
            navigator.vibrate?.(hasil.hasil === 'gagal' ? [90, 60, 90] : 60);
            this.jam = setTimeout(() => { this.hasil = null; }, 2600);
        },

        bunyi(hasil) {
            const alat = this.suara.createOscillator(), keras = this.suara.createGain(), kini = this.suara.currentTime;
            alat.frequency.setValueAtTime({ baru: 880, sudah: 560, gagal: 200 }[hasil], kini);
            if (hasil === 'baru') alat.frequency.setValueAtTime(1320, kini + 0.08);
            keras.gain.setValueAtTime(0.16, kini);
            keras.gain.exponentialRampToValueAtTime(0.001, kini + 0.24);
            alat.connect(keras).connect(this.suara.destination);
            alat.start(kini);
            alat.stop(kini + 0.25);
        },

        gantiSenter() {
            this.senter = !this.senter;
            this.kamera.senter(this.senter).catch(() => { this.senter = false; });
        },

        matikan() {
            this.kamera?.matikan();
            this.layar?.release();
            this.kamera = this.layar = this.hasil = null;
            this.nyala = this.senter = false;
        },

        destroy() {
            this.matikan();
        },
    }));
</script>
@endscript
