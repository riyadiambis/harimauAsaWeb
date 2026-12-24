<x-layout.auth judul="Lengkapi datamu">
    <div class="flex flex-col gap-2">
        <h1 class="font-judul text-judul-halaman text-ink">Lengkapi datamu</h1>
        <p class="text-isi text-ink-muted">Supaya pengurus bisa menghubungimu dan mencatat latihanmu.</p>
    </div>

    <form method="POST" action="{{ route('profil-saya.simpan') }}" class="flex flex-col gap-5">
        @csrf
        @method('PUT')
        <input type="hidden" name="dari" value="lengkapi">
        <x-kolom nama="no_hp" label="Nomor WhatsApp" tipe="tel" :nilai="old('no_hp', $user->no_hp)" keterangan="Hanya dilihat pengurus." autocomplete="tel" inputmode="tel" />
        @if ($ranting !== null)
            <x-pilih-ranting :$ranting keterangan="Tempatmu biasa latihan. Hanya bisa kamu isi sekali." />
        @endif
        <x-tombol>Simpan</x-tombol>
    </form>

    <p class="text-center text-isi"><x-tautan :href="route('dasbor')">Nanti saja</x-tautan></p>
</x-layout.auth>
