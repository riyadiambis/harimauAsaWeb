<x-layout.portal judul="Kode masuk dua langkah" aktif="saya">
    <x-kepala-portal judul="Kode masuk dua langkah" pengantar="Orang yang tahu kata sandimu tetap tidak bisa masuk tanpa HP-mu." />

    <x-lembar class="grid items-start gap-5 md:grid-cols-2">
        @if (session('status'))
            <p role="status" class="rounded-kontrol bg-state-paid-latar px-5 py-4 font-semibold text-state-paid md:col-span-2">{{ session('status') }}</p>
        @endif

        @if ($sejak)
            <section class="rounded-kartu bg-surface p-6">
                <h2 class="font-judul text-[24px] font-bold">Sedang menyala</h2>
                <p class="mt-2">Dipasang {{ $sejak->translatedFormat('j F Y') }}. Setiap kali masuk, kamu diminta enam angka dari aplikasi autentikator.</p>
                <p class="mt-2 text-ink-muted">Mau ganti HP? Matikan dulu di sini, lalu pasang lagi dari HP yang baru.</p>
            </section>

            <form method="POST" action="{{ route('dua-langkah.matikan') }}" class="flex flex-col gap-5 rounded-kartu bg-surface-alt p-6">
                @csrf
                @method('DELETE')
                <h2 class="font-judul text-[24px] font-bold">Matikan</h2>
                <x-kolom nama="kode" label="Kode dari aplikasi autentikator" inputmode="numeric" autocomplete="one-time-code" maxlength="7" />
                <x-tombol jenis="gelap">Matikan kode dua langkah</x-tombol>
            </form>
        @else
            <section class="flex flex-col items-center gap-4 rounded-kartu bg-surface p-6 text-center">
                <h2 class="font-judul text-[24px] font-bold">Pindai kode ini</h2>
                <img src="{{ $gambar }}" alt="Kode QR untuk aplikasi autentikator" width="240" height="240" class="size-60 rounded-kontrol">
                <x-tombol :href="$tautan" jenis="gelap" class="w-full md:hidden">Buka di aplikasi autentikator</x-tombol>
                <details class="w-full rounded-kartu bg-canvas px-5 text-left">
                    <summary class="flex min-h-14 cursor-pointer items-center font-bold">Tidak bisa memindai?</summary>
                    <p class="pb-5">Ketik kunci ini di aplikasinya: <span class="font-bold break-all">{{ trim(chunk_split($kunci, 4, ' ')) }}</span></p>
                </details>
            </section>

            <form method="POST" action="{{ route('dua-langkah.pasang') }}" class="flex flex-col gap-5 rounded-kartu bg-surface-alt p-6">
                @csrf
                <h2 class="font-judul text-[24px] font-bold">Cara memasang</h2>
                <ol class="list-decimal space-y-2 pl-6">
                    <li>Pasang Google Authenticator atau aplikasi sejenis di HP.</li>
                    <li>Pindai kode di halaman ini dari sana. Kalau memasangnya dari HP ini juga, pakai tombol di bawah kodenya.</li>
                    <li>Ketik enam angka yang muncul untuk memastikan cocok.</li>
                </ol>
                <x-kolom nama="kode" label="Enam angka dari aplikasi" inputmode="numeric" autocomplete="one-time-code" maxlength="7" />
                <x-tombol>Nyalakan</x-tombol>
            </form>
        @endif
    </x-lembar>
</x-layout.portal>
