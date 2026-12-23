<x-layout.auth judul="Daftar">
    <form method="POST" action="{{ route('daftar') }}" class="flex flex-col gap-6">
        @csrf

        <div class="flex flex-col gap-2">
            <h1 class="font-judul text-judul-halaman text-ink">Daftar jadi anggota</h1>
            <p class="text-isi text-ink-muted">
                Pengurus akan meninjau pendaftaranmu sebelum akun bisa dipakai.
            </p>
        </div>

        <div class="flex flex-col gap-5">
            <x-kolom
                nama="nama"
                label="Nama lengkap"
                :nilai="old('nama')"
                autocomplete="name"
                autofocus
            />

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

            <x-kolom nama="no_hp" label="Nomor WhatsApp" tipe="tel" :nilai="old('no_hp')" keterangan="Hanya dilihat pengurus, untuk menghubungimu." autocomplete="tel" inputmode="tel" />

            <div class="flex flex-col gap-1.5">
                <label for="ranting_id" class="text-label font-semibold">Ranting</label>
                <select id="ranting_id" name="ranting_id" class="h-14 w-full rounded-kontrol border-2 border-line-kontrol bg-surface px-4 text-isi">
                    <option value="">Belum tahu</option>
                    @foreach ($ranting as $r)
                        <option value="{{ $r->id }}" @selected((int) old('ranting_id') === $r->id)>{{ $r->nama }}, {{ $r->wilayah->nama }}</option>
                    @endforeach
                </select>
                @error('ranting_id')<p class="text-label font-semibold text-state-late">{{ $message }}</p>@enderror
            </div>

            <x-kolom
                nama="password"
                label="Kata sandi"
                tipe="password"
                autocomplete="new-password"
                keterangan="Minimal 8 karakter, jangan hanya angka."
            />

            <x-kolom
                nama="password_confirmation"
                label="Ulangi kata sandi"
                tipe="password"
                autocomplete="new-password"
            />

            <fieldset @error('persetujuan') aria-describedby="persetujuan-galat" @enderror>
                <legend class="text-label font-semibold">Umurmu</legend>
                @foreach ([
                    'sendiri' => 'Aku sudah 18 tahun ke atas',
                    'wali' => 'Aku belum 18 tahun, dan orang tua atau waliku mengizinkan aku mendaftar',
                ] as $nilai => $tulisan)
                    <label class="flex min-h-12 items-center gap-3 py-2">
                        <input type="radio" name="persetujuan" value="{{ $nilai }}" required class="size-6 flex-none accent-brand" @checked(old('persetujuan') === $nilai)>
                        {{ $tulisan }}
                    </label>
                @endforeach
                @error('persetujuan')<p id="persetujuan-galat" class="text-label font-semibold text-state-late">{{ $message }}</p>@enderror
            </fieldset>
        </div>

        @if (App\Models\Setting::nilai('daftar_anggota_publik'))
            <p class="text-label text-ink-muted">Setelah disetujui, nama dan sabukmu tampil di halaman Struktur yang bisa dibuka semua orang.</p>
        @endif

        <p class="text-label text-ink-muted">Datamu dipakai untuk urusan perguruan saja. <x-tautan :href="route('privasi')">Baca kebijakan privasi</x-tautan>.</p>

        <div aria-hidden="true" class="absolute -left-[9999px]">
            <label for="situs">Jangan diisi</label>
            <input id="situs" name="situs" tabindex="-1" autocomplete="off">
        </div>

        <x-tombol>Daftar</x-tombol>
    </form>

    <p class="text-center text-isi text-ink-muted">
        Sudah punya akun?
        <x-tautan href="{{ route('masuk') }}">Masuk</x-tautan>
    </p>
</x-layout.auth>
