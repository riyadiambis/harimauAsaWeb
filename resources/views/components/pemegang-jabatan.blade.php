@props(['bagan'])

{{-- Orangnya yang utama, jabatannya keterangan. Pimpinan satu balok besar berisi
     pendampingnya, di bawahnya satu kartu untuk tiap cabang. --}}
@php
    $pimpinan = [];
    $cabang = [];
    $pilah = function ($daftar, int $tingkat) use (&$pilah, &$pimpinan, &$cabang): void {
        foreach ($daftar as $j) {
            if ($j->pendamping) {
                continue;
            }

            $tingkat < 2 ? $pimpinan[] = [$j, $tingkat] : $cabang[] = $j;

            if ($tingkat < 2) {
                $pilah($j->children, $tingkat + 1);
            }
        }
    };
    $pilah($bagan, 0);
    $turunan = function ($jabatan) use (&$turunan): array {
        return $jabatan->children->flatMap(fn ($j): array => [$j, ...$turunan($j)])->all();
    };
    $inisial = fn (?string $nama): string => $nama === null ? '' : collect(explode(' ', $nama))->filter()->take(2)->map(fn (string $k): string => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col gap-4 lg:gap-5']) }}>
    <ul class="grid items-stretch gap-4 lg:grid-cols-2 lg:gap-5">
        @foreach ($pimpinan as [$j, $tingkat])
            <li class="flex flex-col {{ $tingkat === 0 ? 'rounded-[48px_20px_20px_20px] bg-action text-malam' : 'rounded-[20px_20px_48px_20px] bg-nila text-surface' }} p-6 md:p-8">
                <div class="flex items-center gap-4">
                    <span aria-hidden="true" class="segi-enam grid h-17 w-20 flex-none place-items-center font-judul text-[24px] font-bold {{ $tingkat === 0 ? 'bg-malam text-surface' : 'bg-action text-malam' }}">{{ $inisial($j->pemegang()) }}</span>
                    <p class="min-w-0"><span class="block font-semibold">{{ $j->nama_jabatan }}</span><span class="block font-judul text-[26px] leading-tight font-bold text-balance md:text-[30px]">{{ $j->pemegang() ?? 'Belum ditunjuk' }}</span></p>
                </div>
                @if (($pendamping = $j->children->where('pendamping', true))->isNotEmpty())
                    <ul class="mt-5 border-t {{ $tingkat === 0 ? 'border-malam/40' : 'border-awan/40' }} pt-2">
                        @foreach ($pendamping as $p)
                            <li class="flex flex-wrap items-baseline justify-between gap-x-4 py-2"><span>{{ $p->nama_jabatan }}</span><span class="font-bold">{{ $p->pemegang() ?? 'Belum ditunjuk' }}</span></li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>

    @if ($cabang)
        <ul class="grid items-start gap-4 md:grid-cols-2 lg:gap-5">
            @foreach ($cabang as $j)
                <li class="overflow-hidden rounded-kartu bg-surface">
                    <p class="bg-persik px-6 py-4 text-malam"><span class="block">{{ $j->nama_jabatan }}</span><span class="block text-[20px] leading-snug font-bold">{{ $j->pemegang() ?? 'Belum ditunjuk' }}</span></p>
                    @if ($bawah = $turunan($j))
                        <ul class="px-6 py-2">
                            @foreach ($bawah as $b)
                                <li class="flex flex-wrap items-baseline justify-between gap-x-4 border-line py-3 not-last:border-b"><span>{{ $b->nama_jabatan }}</span><span class="{{ $b->pemegang() ? 'font-bold' : 'text-ink-muted' }}">{{ $b->pemegang() ?? 'Belum ditunjuk' }}</span></li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</div>
