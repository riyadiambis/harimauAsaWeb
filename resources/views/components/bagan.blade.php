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

{{-- Bagan yang lebih lebar dari layarnya mengecil sampai muat, tidak digulir. --}}
<div class="hidden overflow-hidden pb-4 lg:block" x-data="{ skala: 1, ukur() { this.skala = Math.min(1, this.$el.clientWidth / {{ $lebar }}) } }" x-init="ukur()" x-on:resize.window="ukur()" :style="{ height: `${ {{ $tinggi }} * skala + 16 }px` }">
    <div class="relative mx-auto origin-top-left" style="width: {{ $lebar }}px; height: {{ $tinggi }}px" :style="skala < 1 ? { transform: `scale(${skala})`, margin: '0' } : {}">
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
