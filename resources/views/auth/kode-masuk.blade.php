<x-layout.auth judul="Kode masuk">
    <form method="POST" action="{{ route('kode-masuk.periksa') }}" class="flex flex-col gap-6">
        @csrf

        <div class="flex flex-col gap-2">
            <h1 class="font-judul text-judul-halaman text-ink">Satu langkah lagi</h1>
            <p class="text-isi text-ink-muted">Buka aplikasi autentikator di HP-mu, lalu ketik enam angka untuk Harimau Asa.</p>
        </div>

        <x-kolom nama="kode" label="Kode masuk" inputmode="numeric" autocomplete="one-time-code" maxlength="7" autofocus class="text-[24px] font-bold tracking-[0.2em]" />

        <x-tombol>Lanjut masuk</x-tombol>
        <p class="text-label text-ink-muted">HP-mu hilang atau diganti? Minta Admin mematikan kode masukmu.</p>
    </form>

    <form method="POST" action="{{ route('keluar') }}" class="text-center">
        @csrf
        <button type="submit" class="min-h-12 cursor-pointer text-label font-bold text-brand underline underline-offset-4 hover:text-ink">Keluar</button>
    </form>
</x-layout.auth>
