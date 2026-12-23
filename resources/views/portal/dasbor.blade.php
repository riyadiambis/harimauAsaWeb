@php
    use App\Support\Kas\RumahKas;

    $rupiah = fn (int $n): string => 'Rp'.number_format($n, 0, ',', '.');
    $warga = $member?->tingkat_keanggotaan === 'warga';
@endphp

<x-layout.portal judul="Beranda saya" aktif="rumah">
    {{-- Harimau sesuai sabuk: tanda pengenal halaman ini. --}}
    <section aria-label="Tingkat sabukmu" class="relative isolate overflow-hidden px-5 pt-9 text-surface md:mb-5 md:grid md:grid-cols-[3fr_2fr] md:items-center md:gap-8 md:rounded-[36px] md:bg-nila md:px-10 md:py-8">
        <x-kunang />
        <div>
            <h1 class="font-judul text-judul-halaman text-balance">Halo, {{ strtok($user->nama, ' ') }}</h1>
            <p class="mt-3 flex items-center gap-3 text-[20px] font-bold"><span aria-hidden="true" class="h-4 w-12 flex-none rounded-[4px] border-2 border-surface {{ $sabuk['warna'] }}"></span>{{ $sabuk['nama'] }}</p>
            <p class="mt-1 max-w-[26em] text-awan">{{ $sabuk['arti'] }}</p>
        </div>
        <img src="{{ $sabuk['gambar'] }}" alt="{{ $sabuk['alt'] }}" width="640" height="485" data-masuk class="napas mx-auto h-auto w-full max-w-[230px] md:max-w-[340px]">
    </section>

    <x-lembar class="flex flex-col gap-5">
        @if (session('status'))
            <p role="status" class="rounded-kontrol bg-state-paid-latar px-5 py-4 font-semibold text-state-paid">{{ session('status') }}</p>
        @endif

        @foreach ($belum as $t)
            <section class="flex flex-col gap-4 rounded-kartu bg-persik p-6 text-malam md:flex-row md:items-center md:justify-between">
                <div>
                    <h2 class="text-judul-kartu">{{ $t->kumpulan_id ? $t->labelUntuk() : 'Kas '.$t->labelUntuk() }}</h2>
                    <p>{{ $rupiah($t->nominal_tagihan) }} belum dibayar{{ $t->totalDenda() > 0 ? ', termasuk denda' : '' }}@if ($t->period?->tanggal_tutup){{ $t->period->tanggal_tutup->endOfDay()->isFuture() ? ', paling lambat '.$t->period->tanggal_tutup->translatedFormat('j F Y') : ', sudah lewat tanggal '.$t->period->tanggal_tutup->translatedFormat('j F Y') }}@endif @if ($t->kumpulan?->tanggal_tutup), paling lambat {{ $t->kumpulan->tanggal_tutup->translatedFormat('j F Y') }}@endif</p>
                </div>
                <x-tombol :href="route('kas.bayar', $t)" class="flex-none">Bayar sekarang</x-tombol>
            </section>
        @endforeach

        @foreach ($diperiksa as $t)
            <a href="{{ route('kas.bayar', $t) }}" class="flex min-h-14 items-center justify-between gap-3 rounded-kartu bg-state-wait-latar px-6 py-4 font-semibold text-state-wait">Bukti {{ $t->labelUntuk() }} sedang diperiksa<x-ikon nama="lanjut" /></a>
        @endforeach

        @if ($adaTagihan && $belum->isEmpty() && $diperiksa->isEmpty())
            <p class="rounded-kartu bg-state-paid-latar px-6 py-4 font-semibold text-state-paid">Semua tagihanmu sudah lunas. Terima kasih.</p>
        @endif

        @if ($jendela)
            <section aria-labelledby="judul-rumah" class="rounded-[36px] bg-nila px-3 py-6 text-surface md:px-[8%]">
                <div class="mb-2 flex flex-wrap items-center justify-between gap-x-4 px-3">
                    <h2 id="judul-rumah" class="font-judul text-[26px] font-bold">Rumah kas {{ now()->year }}</h2>
                    <a href="{{ route('kas') }}" class="flex min-h-12 items-center font-bold underline underline-offset-4">Lihat rincian</a>
                </div>
                <x-rumah-lamin :jendela="$jendela" :tahun="now()->year" />
            </section>
        @endif

        <div class="grid items-start gap-5 md:grid-cols-2">
            <section aria-labelledby="judul-pengumuman" class="rounded-[48px_20px_20px_20px] bg-surface-alt p-7">
                <h2 id="judul-pengumuman" class="font-judul text-[24px] font-bold">Pengumuman</h2>
                @if ($pengumuman->isEmpty())
                    <p class="mt-2 text-ink-muted">Belum ada pengumuman baru.</p>
                @else
                    <ul class="mt-2">
                        @foreach ($pengumuman as $post)
                            <li class="border-line-kontrol/50 not-last:border-b">
                                <a href="{{ route('kabar-anggota.baca', $post->slug) }}" class="block py-3">
                                    <span class="block font-bold">{{ $post->judul }}</span>
                                    <span class="block text-label text-ink-muted">{{ $post->penting ? 'Penting, ' : '' }}{{ $post->published_at->translatedFormat('j F Y') }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section aria-labelledby="judul-data" class="overflow-hidden rounded-[20px_48px_20px_20px] bg-surface p-7">
                <div aria-hidden="true" class="-mx-7 -mt-7 mb-5 h-4 border-b border-line {{ $sabuk['warna'] }}"></div>
                <h2 id="judul-data" class="font-judul text-[24px] font-bold">Data diri</h2>
                <dl class="mt-2">
                    @foreach (array_filter([
                        'Nomor induk' => $member?->nia ?? 'Belum terbit',
                        'Tingkat' => $member?->labelTingkatKeanggotaan(),
                        'Ranting' => $member?->ranting?->nama ?? 'Belum diisi',
                        'Bergabung' => $member?->tanggal_gabung?->translatedFormat('F Y'),
                    ]) as $nama => $isi)
                        <div class="flex justify-between gap-4 border-b border-line py-3"><dt class="text-ink-muted">{{ $nama }}</dt><dd class="text-right font-bold">{{ $isi }}</dd></div>
                    @endforeach
                </dl>
                <x-tautan :href="route('profil-saya')" class="mt-2 inline-flex min-h-12 items-center">{{ $member?->ranting_id === null || ($warga && ! $member->no_warga) ? 'Lengkapi data diri' : 'Ubah data diri' }}</x-tautan>
            </section>
        </div>

        <nav aria-label="Pintasan" class="grid gap-3 md:grid-cols-2">
            @if ($warga)
                <a href="{{ route('materi') }}" class="tekan flex min-h-18 items-center gap-4 rounded-[40px_16px_40px_16px] bg-brand px-6 py-4 font-bold text-surface"><x-ikon nama="materi" />Materi jurus<x-ikon nama="lanjut" class="ml-auto size-6" /></a>
            @else
                <a href="{{ route('menjadi-warga') }}" class="tekan flex min-h-18 items-center gap-4 rounded-[40px_16px_40px_16px] bg-brand px-6 py-4 font-bold text-surface"><x-ikon nama="saya" />Cara menjadi Warga<x-ikon nama="lanjut" class="ml-auto size-6" /></a>
            @endif
            <a href="{{ route('kumpulan') }}" class="tekan flex min-h-18 items-center gap-4 rounded-[16px_40px_16px_40px] bg-senja px-6 py-4 font-bold text-malam"><x-ikon nama="kumpulan" />Kumpulan dana<x-ikon nama="lanjut" class="ml-auto size-6" /></a>
            @if ($member?->berhakKartu())
                <a href="{{ route('kartu') }}" class="tekan flex min-h-18 items-center gap-4 rounded-[16px_40px_16px_40px] bg-surface-alt px-6 py-4 font-bold"><x-ikon nama="kartu" />Kartu anggota<x-ikon nama="lanjut" class="ml-auto size-6" /></a>
            @endif
            <a href="{{ route('latihan') }}" class="tekan flex min-h-18 items-center gap-4 rounded-[40px_16px_40px_16px] bg-surface-alt px-6 py-4 font-bold"><x-ikon nama="latihan" />Latihan saya<x-ikon nama="lanjut" class="ml-auto size-6" /></a>
        </nav>
    </x-lembar>
</x-layout.portal>
