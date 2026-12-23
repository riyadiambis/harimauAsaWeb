<x-layout.auth judul="Masuk">
    <form method="POST" action="{{ route('masuk') }}" class="flex flex-col gap-6">
        @csrf

        <div class="flex flex-col gap-2">
            <h1 class="font-judul text-judul-halaman text-ink">Masuk ke portal</h1>
            <p class="text-isi text-ink-muted">Untuk anggota dan warga perguruan.</p>
        </div>

        {{-- Pesan A-5, A-6, status tidak aktif, dan batas percobaan semuanya
             bersifat form, bukan per kolom — jadi ditampilkan sekali di atas. --}}
        @if ($errors->any())
            <div class="rounded-kontrol bg-state-late-latar px-4 py-3" role="alert">
                <p class="text-isi font-semibold text-state-late">{{ $errors->first() }}</p>
            </div>
        @endif

        <div class="flex flex-col gap-5">
            <x-kolom
                nama="username"
                label="Username"
                :nilai="old('username')"
                autocomplete="username"
                autocapitalize="none"
                autofocus
                :galat="false"
            />

            <x-kolom
                nama="password"
                label="Kata sandi"
                tipe="password"
                autocomplete="current-password"
                :galat="false"
            />

            <label class="flex min-h-12 items-center gap-3 text-isi text-ink">
                <input
                    type="checkbox"
                    name="ingat_saya"
                    value="1"
                    class="size-6 accent-brand"
                    @checked(old('ingat_saya'))
                >
                Ingat saya
            </label>
        </div>

        <x-tombol>Masuk</x-tombol>
    </form>

    @if (App\Support\Google::aktif())
        <a href="{{ route('google.masuk') }}" class="tekan inline-flex min-h-14 items-center justify-center rounded-full border-2 border-line-kontrol bg-surface px-7 text-isi font-bold text-malam hover:bg-surface-alt">Masuk dengan Google</a>
    @endif

    <div class="flex flex-col gap-2 text-center">
        <p class="text-isi text-ink-muted">
            Belum punya akun?
            <x-tautan href="{{ route('daftar') }}">Daftar</x-tautan>
        </p>
        <p class="text-label text-ink-muted">Lupa kata sandi?
            @if ($tautanPengurus)
                <x-tautan :href="$tautanPengurus" target="_blank" rel="noopener" class="inline-flex min-h-12 items-center">Hubungi pengurus</x-tautan>
            @else
                Hubungi pengurus.
            @endif
        </p>
    </div>
</x-layout.auth>
