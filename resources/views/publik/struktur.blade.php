@php
    use App\Support\Sabuk;

    $daftar = $anggota === null ? collect() : $ranting->map(fn ($r) => [$r->nama, 'Cabang '.$r->wilayah->nama, $anggota->get($r->id, collect()), $r])
        ->push(['Belum memilih ranting', null, $anggota->get(0, collect()), null])
        ->filter(fn ($baris) => $baris[1] !== null || $baris[2]->isNotEmpty());
@endphp

<x-layout.publik judul="Struktur perguruan" :pengantar="$periode?->nama">
    <div class="flex flex-col gap-16 md:gap-20">
        <section aria-labelledby="judul-pengurus">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                <h2 id="judul-pengurus" class="font-judul text-judul-bagian">Pengurus</h2>
                @if ($semuaPeriode->count() > 1)
                    <nav aria-label="Masa kepengurusan" class="flex flex-wrap gap-2">
                        @foreach ($semuaPeriode as $p)
                            <a href="{{ route('struktur', ['periode' => $p->id]) }}" @if ($p->is($periode)) aria-current="true" @endif class="flex min-h-12 items-center rounded-full px-5 font-bold {{ $p->is($periode) ? 'bg-nila text-surface' : 'bg-surface-alt' }}">{{ $p->tahun_mulai }} sampai {{ $p->tahun_selesai }}</a>
                        @endforeach
                    </nav>
                @endif
            </div>

            @if ($bagan->isEmpty())
                <p class="rounded-kartu bg-surface p-6">Susunan pengurus belum diisi.</p>
            @else
                {{-- HP selalu daftar orang. Di komputer bisa berpindah ke bagan. --}}
                <div class="group">
                    <fieldset class="mb-6 hidden w-fit gap-1 rounded-full bg-surface p-1.5 lg:flex">
                        <legend class="sr-only">Cara menampilkan pengurus</legend>
                        @foreach (['orang' => 'Orangnya', 'bagan' => 'Bagan'] as $nilai => $tulisan)
                            <label class="flex min-h-12 cursor-pointer items-center rounded-full px-6 font-bold has-checked:bg-nila has-checked:text-surface has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-action"><input type="radio" name="tampilan" value="{{ $nilai }}" @checked($loop->first) class="sr-only">{{ $tulisan }}</label>
                        @endforeach
                    </fieldset>
                    <x-pemegang-jabatan :$bagan class="lg:group-has-[[value=bagan]:checked]:hidden" />
                    <div class="hidden lg:group-has-[[value=bagan]:checked]:block"><x-bagan :$bagan /></div>
                </div>
            @endif
        </section>

        <section aria-labelledby="judul-anggota">
            <h2 id="judul-anggota" class="mb-6 font-judul text-judul-bagian">{{ $anggota === null ? 'Cabang dan ranting' : 'Warga dan anggota' }}</h2>

            @if ($anggota === null)
                <ul class="grid gap-3 md:grid-cols-2">
                    @foreach ($ranting as $r)
                        <li class="rounded-kartu bg-surface-alt p-6"><p class="text-judul-kartu">Ranting {{ $r->nama }}</p><p class="text-ink-muted">Cabang {{ $r->wilayah->nama }}</p>@if ($latihan = implode('. ', array_filter([$r->jadwal_latihan, $r->tempat_latihan])))<p class="mt-1 font-semibold">Latihan: {{ $latihan }}</p>@endif</li>
                    @endforeach
                </ul>
                <p class="mt-5">Daftar nama hanya terlihat oleh anggota. <x-tautan :href="route('masuk')" class="inline-flex min-h-12 items-center">Masuk dulu</x-tautan></p>
            @else
                <div class="grid items-start gap-5 md:grid-cols-2">
                    @foreach ($daftar as [$nama, $cabang, $orang, $r])
                        <section class="overflow-hidden rounded-[48px_20px_48px_20px] bg-surface">
                            <div class="{{ $loop->odd ? 'bg-brand text-surface' : 'bg-senja text-malam' }} px-7 py-5">
                                <h3 class="text-judul-kartu">{{ $cabang ? 'Ranting '.$nama : $nama }}</h3>
                                <p>{{ implode(', ', array_filter([$cabang, $orang->count().' orang'])) }}</p>
                                @if ($latihan = implode('. ', array_filter([$r?->jadwal_latihan, $r?->tempat_latihan])))
                                    <p class="mt-1 font-semibold">Latihan: {{ $latihan }}</p>
                                @endif
                            </div>
                            <ul data-ikat class="px-7 pt-2 pb-5">
                                @foreach ($orang as $m)
                                    <li class="flex items-center gap-3 border-line py-3 not-last:border-b">
                                        <span aria-hidden="true" class="h-4 w-10 flex-none rounded-[4px] border border-line-kontrol {{ Sabuk::ke($m->tingkatan_urutan)['warna'] }}"></span>
                                        <span class="min-w-0 flex-1 font-bold">{{ $m->user->nama }}</span>
                                        <span class="flex-none text-right text-label text-ink-muted">{{ $m->labelTingkatan() }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-layout.publik>
