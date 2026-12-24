@php($warna = [1 => ['bg-sabuk-hitam', 'bg-sabuk-kuning'], 2 => ['bg-sabuk-kuning', 'bg-sabuk-oren'], 3 => ['bg-sabuk-oren', 'bg-sabuk-merah1']])

<x-layout.portal judul="Pedoman latihan" aktif="materi">
    <x-kepala-portal judul="Pedoman latihan" pengantar="Yang harus dikuasai sebelum ujian kenaikan sabuk." :kembali="auth()->user()->can('tonton', App\Models\Materi::class) ? route('materi') : null" />

    <x-lembar class="flex flex-col gap-4">
        @forelse ($jenjang as $n => $bagian)
            <details name="jenjang" @if ($n === $kini || ($loop->first && ! in_array($kini, [1, 2, 3], true))) open @endif class="group overflow-hidden rounded-kartu bg-surface">
                <summary class="flex min-h-20 cursor-pointer list-none items-center gap-4 px-5 py-4 group-open:bg-nila group-open:text-surface md:px-7 [&::-webkit-details-marker]:hidden">
                    <span aria-hidden="true" class="flex h-6 w-16 flex-none overflow-hidden rounded-[5px] border-2 border-malam group-open:border-surface"><span class="flex-1 {{ $warna[$n][0] }}"></span><span class="flex-1 {{ $warna[$n][1] }}"></span></span>
                    <span class="min-w-0 flex-1"><span class="block font-judul text-[22px] leading-tight font-bold md:text-[26px]">{{ App\Support\Pedoman::JENJANG[$n] }}</span>@if ($n === $kini)<span class="block font-semibold">Jenjangmu sekarang</span>@endif</span>
                    <x-ikon nama="lanjut" class="size-6 flex-none transition-transform group-open:rotate-90 motion-reduce:transition-none" />
                </summary>
                <div class="grid content-start gap-x-12 gap-y-6 px-5 pt-5 pb-7 md:grid-cols-2 md:px-7">
                    @foreach (array_filter($bagian) as $nama => $isi)
                        <section class="{{ $nama === 'Teknik' ? 'md:col-start-2 md:row-span-3 md:row-start-1' : '' }}">
                            <h2 class="font-judul text-[20px] font-bold">{{ $nama }}</h2>
                            <ul class="mt-1">
                                @foreach ($isi as $butir)<li class="border-line py-2 not-last:border-b">{{ $butir }}</li>@endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            </details>
        @empty
            <section class="rounded-kartu bg-surface p-6">
                <h2 class="font-judul text-[24px] font-bold">Pedomannya belum diisi</h2>
                <p class="mt-2 text-ink-muted">Isinya muncul di sini setelah ditulis Guru Besar atau pengurus.</p>
            </section>
        @endforelse
    </x-lembar>
</x-layout.portal>
