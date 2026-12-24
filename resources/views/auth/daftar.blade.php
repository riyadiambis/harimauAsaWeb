{{-- Dua langkah pendek. Tanpa JavaScript keduanya tampil sekaligus. Ranting
     ditanyakan sesudah akunnya disetujui, di halaman Lengkapi datamu. --}}
<x-layout.auth judul="Daftar">
    <form method="POST" action="{{ route('daftar') }}" class="flex flex-col gap-6"
        x-data="{
            langkah: @js($errors->hasAny(['username', 'password']) && ! $errors->hasAny(['nama', 'no_hp', 'persetujuan']) ? 2 : 1),
            lanjut() {
                const salah = [...this.$refs.satu.querySelectorAll('input')].find((i) => ! i.checkValidity());
                if (salah) return salah.reportValidity();
                this.langkah = 2;
                this.$nextTick(() => document.getElementById('username').focus());
            },
        }"
        x-on:keydown.enter="if (langkah === 1 && $event.target.tagName === 'INPUT') { $event.preventDefault(); lanjut() }">
        @csrf

        <div class="flex flex-col gap-3">
            <h1 class="font-judul text-judul-halaman text-ink">Daftar jadi anggota</h1>
            <div x-cloak class="flex items-center gap-3">
                <p class="text-label font-semibold" aria-live="polite" x-text="`Langkah ${langkah} dari 2`"></p>
                <span aria-hidden="true" class="flex flex-1 gap-1.5"><span class="h-1.5 flex-1 rounded-full bg-action"></span><span class="h-1.5 flex-1 rounded-full transition-colors" :class="langkah === 2 ? 'bg-action' : 'bg-line'"></span></span>
            </div>
        </div>

        <div x-ref="satu" x-show="langkah === 1" class="flex flex-col gap-5">
            <x-kolom nama="nama" label="Nama lengkap" :nilai="old('nama')" autocomplete="name" required autofocus />
            <x-kolom nama="no_hp" label="Nomor WhatsApp" tipe="tel" :nilai="old('no_hp')" keterangan="Hanya dilihat pengurus, untuk mengabari hasil pendaftaranmu." autocomplete="tel" inputmode="tel" required pattern="(\+?62|0)8[0-9]{7,12}" title="Contoh 081234567890, tanpa spasi" />

            <fieldset @error('persetujuan') aria-describedby="persetujuan-galat" @enderror>
                <legend class="text-label font-semibold">Umurmu</legend>
                @foreach ([
                    'sendiri' => '18 tahun ke atas',
                    'wali' => 'Belum 18 tahun, dan orang tua atau wali mengizinkan',
                ] as $nilai => $tulisan)
                    <label class="flex min-h-12 items-center gap-3 py-2">
                        <input type="radio" name="persetujuan" value="{{ $nilai }}" required class="size-6 flex-none accent-brand" @checked(old('persetujuan') === $nilai)>
                        {{ $tulisan }}
                    </label>
                @endforeach
                @error('persetujuan')<p id="persetujuan-galat" class="text-label font-semibold text-state-late">{{ $message }}</p>@enderror
            </fieldset>

            <button type="button" x-cloak x-on:click="lanjut()" class="tekan min-h-14 cursor-pointer rounded-full bg-action px-7 font-bold text-malam">Lanjut</button>
        </div>

        <div x-show="langkah === 2" class="flex flex-col gap-5">
            {{-- A-1: ketersediaan dicek sambil mengetik, tidak menunggu submit. --}}
            <div
                x-data="{
                    nilai: @js(old('username', '')),
                    status: 'diam',
                    pesan: {
                        memeriksa: 'Memeriksa…',
                        tersedia: 'Username tersedia.',
                        terpakai: 'Username ini sudah dipakai. Coba yang lain.',
                        tidak_valid: 'Gunakan 4–20 karakter: huruf kecil, angka, dan garis bawah.',
                    },
                    async periksa() {
                        const u = this.nilai.trim().toLowerCase();

                        if (u === '') {
                            this.status = 'diam';
                            return;
                        }

                        this.status = 'memeriksa';

                        try {
                            const respons = await fetch(
                                '{{ route('cek-username') }}?username=' + encodeURIComponent(u),
                                { headers: { Accept: 'application/json' } }
                            );
                            const data = await respons.json();

                            this.status = data.tersedia
                                ? 'tersedia'
                                : (data.valid ? 'terpakai' : 'tidak_valid');
                        } catch (e) {
                            // Gagal menghubungi server bukan alasan menghalangi submit —
                            // validasi di server tetap jadi penentu akhir.
                            this.status = 'diam';
                        }
                    },
                }"
            >
                <x-kolom
                    nama="username"
                    label="Username"
                    autocomplete="username"
                    autocapitalize="none"
                    required
                    x-model="nilai"
                    x-on:input.debounce.500ms="periksa()"
                >
                    <p
                        x-cloak
                        x-show="status !== 'diam'"
                        x-text="pesan[status]"
                        :class="{
                            'text-ink-muted': status === 'memeriksa',
                            'text-state-paid': status === 'tersedia',
                            'text-state-late': status === 'terpakai' || status === 'tidak_valid',
                        }"
                        class="text-label font-semibold"
                        aria-live="polite"
                    ></p>
                </x-kolom>
            </div>

            <x-kolom-sandi keterangan="Minimal 8 karakter, jangan hanya angka." autocomplete="new-password" required />

            <p class="text-label text-ink-muted">Pengurus meninjau dulu sebelum akunmu bisa dipakai.@if (App\Models\Setting::nilai('daftar_anggota_publik')) Setelah itu nama dan sabukmu tampil di halaman Struktur.@endif <x-tautan :href="route('privasi')">Kebijakan privasi</x-tautan></p>

            <x-tombol>Daftar</x-tombol>
            <button type="button" x-cloak x-on:click="langkah = 1" class="min-h-12 cursor-pointer font-bold underline underline-offset-4">Kembali</button>
        </div>

        <div aria-hidden="true" class="absolute -left-[9999px]">
            <label for="situs">Jangan diisi</label>
            <input id="situs" name="situs" tabindex="-1" autocomplete="off">
        </div>
    </form>

    <p class="text-center text-isi text-ink-muted">
        Sudah punya akun?
        <x-tautan href="{{ route('masuk') }}">Masuk</x-tautan>
    </p>
</x-layout.auth>
