<x-layout.auth judul="Ganti kata sandi">
    <form method="POST" action="{{ route('ganti-sandi.update') }}" class="flex flex-col gap-6">
        @csrf
        @method('PUT')

        <div class="flex flex-col gap-2">
            <h1 class="font-judul text-judul-halaman text-ink">Ganti kata sandi</h1>
            <p class="text-isi text-ink-muted">
                Kata sandimu baru direset pengurus. Buat kata sandi sendiri dulu
                sebelum melanjutkan.
            </p>
        </div>

        <div class="flex flex-col gap-5">
            <x-kolom
                nama="password"
                label="Kata sandi baru"
                tipe="password"
                autocomplete="new-password"
                keterangan="Minimal 8 karakter."
                autofocus
            />

            <x-kolom
                nama="password_confirmation"
                label="Ulangi kata sandi baru"
                tipe="password"
                autocomplete="new-password"
            />
        </div>

        <x-tombol>Simpan kata sandi</x-tombol>
    </form>

    {{-- Jalan keluar kalau ternyata yang masuk akun orang lain. --}}
    <form method="POST" action="{{ route('keluar') }}" class="text-center">
        @csrf
        <button type="submit" class="min-h-12 cursor-pointer text-label font-bold text-brand underline underline-offset-4 hover:text-ink">
            Keluar
        </button>
    </form>
</x-layout.auth>
