@php($warga = $member?->tingkat_keanggotaan === 'warga')

<x-layout.portal judul="Profil saya" aktif="saya">
    <x-kepala-portal judul="Profil saya" pengantar="Nama, tingkat, dan sabuk diubah oleh pengurus." />

    <x-lembar class="grid items-start gap-5 md:grid-cols-2">
        @if (session('status'))
            <p role="status" class="rounded-kontrol bg-state-paid-latar px-5 py-4 font-semibold text-state-paid md:col-span-2">{{ session('status') }}</p>
        @endif

        <section aria-labelledby="judul-ubah" class="rounded-kartu bg-surface p-6">
            <h2 id="judul-ubah" class="font-judul text-[24px] font-bold">Yang bisa kamu isi</h2>
            <form method="POST" action="{{ route('profil-saya.simpan') }}" class="mt-4 flex flex-col gap-5">
                @csrf
                @method('PUT')

                <x-kolom nama="no_hp" label="Nomor WhatsApp" tipe="tel" :nilai="old('no_hp', $user->no_hp)" keterangan="Hanya dilihat pengurus, untuk menghubungimu." autocomplete="tel" inputmode="tel" />

                @if ($warga)
                    <x-kolom nama="no_warga" label="Nomor warga" :nilai="old('no_warga', $member->no_warga)" keterangan="Delapan angka di kartu tanda warga. Kosongkan kalau kartunya belum ada." inputmode="numeric" maxlength="8" />
                @endif

                @if ($ranting !== null)
                    <div class="flex flex-col gap-1.5">
                        <label for="ranting_id" class="text-label font-semibold">Ranting</label>
                        <select id="ranting_id" name="ranting_id" aria-describedby="ranting-keterangan" class="h-14 w-full rounded-kontrol border-2 border-line-kontrol bg-surface px-4 text-isi">
                            <option value="">Belum tahu</option>
                            @foreach ($ranting as $r)
                                <option value="{{ $r->id }}" @selected((int) old('ranting_id') === $r->id)>{{ $r->nama }}, {{ $r->wilayah->nama }}</option>
                            @endforeach
                        </select>
                        <p id="ranting-keterangan" class="text-label text-ink-muted">Hanya bisa kamu isi sekali. Setelah itu, minta pengurus kalau pindah.</p>
                        @error('ranting_id')<p class="text-label font-semibold text-state-late">{{ $message }}</p>@enderror
                    </div>
                @endif

                <x-tombol>Simpan</x-tombol>
            </form>
        </section>

        <div class="flex flex-col gap-5">
            <section aria-labelledby="judul-data" class="rounded-kartu bg-surface-alt p-6">
                <h2 id="judul-data" class="font-judul text-[24px] font-bold">Data keanggotaan</h2>
                <dl class="mt-2">
                    @foreach (array_filter([
                        'Nama' => $user->nama,
                        'Username' => $user->username,
                        'Nomor induk' => $member?->nia ?? 'Belum terbit',
                        'Tingkat' => $member?->labelTingkatKeanggotaan(),
                        'Sabuk' => $member?->labelTingkatan(),
                        'Ranting' => $member?->ranting ? $member->ranting->nama.', '.$member->ranting->wilayah->nama : 'Belum diisi',
                        'Bergabung' => $member?->tanggal_gabung?->translatedFormat('j F Y'),
                        'Hak akses' => $user->daftarHakAkses(),
                    ]) as $nama => $isi)
                        <div class="flex justify-between gap-4 border-b border-line-kontrol/50 py-3"><dt class="text-ink-muted">{{ $nama }}</dt><dd class="min-w-0 text-right font-bold wrap-break-word">{{ $isi }}</dd></div>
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

            <x-pengingat />

            <nav aria-label="Akun" class="flex flex-col gap-2">
                @foreach (array_filter([
                    $member?->berhakKartu() ? [route('kartu'), 'Kartu anggota'] : null,
                    $member ? [route('latihan'), 'Latihan saya'] : null,
                    [route('ganti-sandi.edit'), 'Ganti kata sandi'],
                    [route('perangkat'), 'Perangkat yang masuk'],
                    [route('dua-langkah'), 'Kode masuk dua langkah: '.($user->dua_langkah_sejak ? 'menyala' : 'mati')],
                    App\Support\Google::aktif() || $user->google_id ? [route('google'), 'Masuk dengan Google: '.($user->google_id ? 'tertaut' : 'belum')] : null,
                    [route('kumpulan'), 'Kumpulan dana'],
                    $user->bolehLihatLaporan() ? [route('laporan'), 'Laporan kas perguruan'] : null,
                    [route('struktur'), 'Struktur dan daftar anggota'],
                    $user->punyaHakAkses() ? [url('/admin'), 'Panel pengelola'] : null,
                ]) as [$alamat, $tulisan])
                    <a href="{{ $alamat }}" class="tekan flex min-h-14 items-center justify-between rounded-kontrol bg-surface px-5 font-bold">{{ $tulisan }}<x-ikon nama="lanjut" /></a>
                @endforeach
                <form method="POST" action="{{ route('keluar') }}">
                    @csrf
                    <button class="tekan flex min-h-14 w-full cursor-pointer items-center justify-between rounded-kontrol bg-surface px-5 font-bold">Keluar<x-ikon nama="keluar" /></button>
                </form>
            </nav>
        </div>
    </x-lembar>
</x-layout.portal>
