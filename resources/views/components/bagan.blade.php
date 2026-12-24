@props(['bagan'])

{{-- Komputer. Letak kotaknya mengikuti kanvas Susunan pengurus di panel (BR-51). --}}
@php
    use App\Support\TataBagan;
    $letak = TataBagan::letak($bagan);
    $lebar = max(array_column($letak, 'x')) + TataBagan::LEBAR;
    $tinggi = max(array_column($letak, 'y')) + TataBagan::TINGGI;
    $semua = [];
    $kumpul = function ($daftar, int $tingkat) use (&$kumpul, &$semua): void {
        foreach ($daftar as $j) {
            $semua[] = [$j, $tingkat];
            $kumpul($j->children, $tingkat + 1);
        }
    };
    $kumpul($bagan, 0);
@endphp

<div class="hidden overflow-x-auto pb-4 lg:block" tabindex="0" role="region" aria-label="Bagan pengurus">
    <div class="relative mx-auto" style="width: {{ $lebar }}px; height: {{ $tinggi }}px">
        <svg aria-hidden="true" width="{{ $lebar }}" height="{{ $tinggi }}" class="absolute inset-0 fill-none stroke-line-kontrol stroke-2"><path d="{{ TataBagan::garis($letak) }}" /></svg>
        <ul>
            @foreach ($semua as [$j, $tingkat])
                <li style="left: {{ $letak[$j->id]['x'] }}px; top: {{ $letak[$j->id]['y'] }}px; width: {{ TataBagan::LEBAR }}px; height: {{ TataBagan::TINGGI }}px" class="absolute flex flex-col justify-center rounded-kartu px-4 text-center {{ $j->pendamping ? 'border-2 border-malam bg-surface' : (['bg-action text-malam', 'bg-nila text-surface', 'bg-persik text-malam'][$tingkat] ?? 'bg-surface-alt') }}">
                    <span class="line-clamp-2 leading-snug">{{ $j->nama_jabatan }}</span>
                    <span class="line-clamp-2 text-[19px] leading-snug font-bold">{{ $j->pemegang() ?? 'Belum diisi' }}</span>
                </li>
            @endforeach
        </ul>
    </div>
</div>
