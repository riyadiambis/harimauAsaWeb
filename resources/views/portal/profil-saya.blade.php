@php($warga = $member?->tingkat_keanggotaan === 'warga')

<x-layout.portal judul="Profil saya" aktif="saya">
    <x-kepala-portal judul="Profil saya" pengantar="Nama, sabuk, dan nomor warga diubah oleh pengurus." />

    {{-- Kartunya di Beranda saya, tautan lain di menunya. Tidak diulang di sini. --}}
    <x-lembar class="grid items-start gap-5 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:gap-7">
        @if (session('status'))
            <p role="status" class="rounded-kontrol bg-state-paid-latar px-5 py-4 font-semibold text-state-paid lg:col-span-2">{{ session('status') }}</p>
        @endif

        <div class="flex flex-col gap-5">
            <section aria-label="Data keanggotaan">
                <dl class="rounded-kartu bg-surface-alt px-6 py-2">
                    @foreach (array_filter([
                        'Nama' => $user->nama,
                        'Nomor warga' => $warga ? ($member->no_warga ?? 'Belum diisi pengurus') : null,
                        ($warga ? 'Nomor induk' : 'Nomor siswa') => $member?->nia ?? 'Belum terbit',
                        'Ranting' => $member?->ranting?->nama ?? 'Belum diisi',
                        'Username' => $user->username,
                        'Bergabung' => $member?->tanggal_gabung?->translatedFormat('j F Y'),
                        'Hak akses' => $user->daftarHakAkses(),
                    ]) as $nama => $isi)
                        <div class="flex justify-between gap-4 border-line-kontrol/50 py-3 not-last:border-b"><dt class="flex-none text-ink-muted">{{ $nama }}</dt><dd class="min-w-0 text-right font-bold wrap-break-word">{{ $isi }}</dd></div>
                    @endforeach
                </dl>
            </section>

            @if ($member)
                <section aria-labelledby="judul-sabuk" class="rounded-kartu bg-surface p-6">
                    <h2 id="judul-sabuk" class="font-judul text-[24px] font-bold">Perjalanan sabuk</h2>
                    <ol class="mt-4">
                        @foreach ($member->perjalananSabuk() as $langkah)
                            <li class="relative flex gap-4 pb-6 last:pb-0">
                                @unless ($loop->last)<span aria-hidden="true" class="absolute top-6 bottom-0 left-[23px] w-0.5 bg-line-kontrol"></span>@endunless
                                <span aria-hidden="true" class="relative mt-1.5 h-4 w-12 flex-none rounded-[4px] border-2 border-malam {{ $langkah['sabuk']['warna'] }}"></span>
                                <span><span class="block font-bold">{{ $langkah['sabuk']['nama'] }}{{ $langkah['sekarang'] ? ', sekarang' : '' }}</span><span class="block text-label text-ink-muted">{{ $langkah['tanggal'] ? 'Sejak '.$langkah['tanggal']->translatedFormat('j F Y') : 'Tanggalnya belum dicatat pengurus' }}</span></span>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif
        </div>

        <div class="flex flex-col gap-5">
            <section aria-labelledby="judul-ubah" class="rounded-kartu bg-surface p-6 lg:p-7">
                <h2 id="judul-ubah" class="font-judul text-[24px] font-bold">Yang bisa kamu isi</h2>
            <form method="POST" action="{{ route('profil-saya.simpan') }}" class="mt-4 flex flex-col gap-5">
                @csrf
                @method('PUT')

                <x-kolom nama="no_hp" label="Nomor WhatsApp" tipe="tel" :nilai="old('no_hp', $user->no_hp)" keterangan="Hanya dilihat pengurus, untuk menghubungimu." autocomplete="tel" inputmode="tel" />

                @if ($ranting !== null)
                    <x-pilih-ranting :$ranting keterangan="Hanya bisa kamu isi sekali. Setelah itu, minta pengurus kalau pindah." />
                @endif

                <x-tombol>Simpan</x-tombol>
            </form>
            </section>

            <x-pengingat />

            <nav aria-label="Keamanan akun">
                <h2 class="mb-2 font-bold">Keamanan akun</h2>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach (array_filter([
                        [route('ganti-sandi.edit'), 'Ganti kata sandi'],
                        [route('perangkat'), 'Perangkat yang masuk'],
                        [route('dua-langkah'), 'Kode dua langkah: '.($user->dua_langkah_sejak ? 'menyala' : 'mati')],
                        App\Support\Google::aktif() || $user->google_id ? [route('google'), 'Akun Google: '.($user->google_id ? 'tertaut' : 'belum')] : null,
                    ]) as [$alamat, $tulisan])
                        <a href="{{ $alamat }}" class="tekan flex min-h-14 items-center justify-between gap-2 rounded-kontrol bg-surface px-5 font-bold">{{ $tulisan }}<x-ikon nama="lanjut" class="size-5 flex-none" /></a>
                    @endforeach
                </div>
            </nav>
        </div>
    </x-lembar>
</x-layout.portal>
