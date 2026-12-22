@props(['href' => null, 'jenis' => 'utama'])

@php
    $warna = [
        'utama' => 'bg-action text-malam hover:bg-action-hover',
        'gelap' => 'bg-malam text-surface hover:bg-panel',
        'terang' => 'bg-surface text-malam hover:bg-surface-alt',
        'malam' => 'bg-panel text-surface hover:bg-panel-aktif',
    ][$jenis];

    $kelas = "tekan inline-flex min-h-14 cursor-pointer items-center justify-center rounded-full px-7 text-center text-isi font-bold {$warna}";
@endphp

{{-- Teks di atas jingga selalu --malam. Putih di atas jingga tidak cukup kontras. --}}
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $kelas]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $kelas]) }}>{{ $slot }}</button>
@endif
