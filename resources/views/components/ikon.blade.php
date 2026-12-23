@props(['nama'])

@php
    $garis = [
        'rumah' => 'M4 11 L12 4 L20 11 V20 H14 V14 H10 V20 H4Z',
        'kas' => 'M4 7H20V19H4Z M4 11H20 M8 15H12',
        'panel' => 'M4 6H20 M4 12H20 M4 18H20 M9 4V8 M15 10V14 M7 16V20',
        'keluar' => 'M14 4H5V20H14 M10 12H21 M17 8L21 12L17 16',
        'kembali' => 'M15 5L8 12L15 19',
        'silang' => 'M6 6L18 18M18 6L6 18',
    ][$nama];
@endphp

<svg {{ $attributes->merge(['class' => 'size-6 flex-none']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $garis }}"/></svg>
