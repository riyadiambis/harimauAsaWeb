@props(['nama'])

@php
    $garis = [
        'rumah' => 'M4 11 L12 4 L20 11 V20 H14 V14 H10 V20 H4Z',
        'kas' => 'M4 7H20V19H4Z M4 11H20 M8 15H12',
        'panel' => 'M4 6H20 M4 12H20 M4 18H20 M9 4V8 M15 10V14 M7 16V20',
        'kumpulan' => 'M12 3L20 7L12 11L4 7Z M4 12L12 16L20 12 M4 17L12 21L20 17',
        'materi' => 'M4 5H20V19H4Z M10 9L15 12L10 15Z',
        'gulungan' => 'M6 4H17A2 2 0 0 1 19 6V20H8A2 2 0 0 1 6 18Z M10 9H15 M10 13H15',
        'bagan' => 'M9 3H15V8H9Z M3 16H9V21H3Z M15 16H21V21H15Z M12 8V12 M6 16V12H18V16',
        'foto' => 'M4 5H20V19H4Z M4 16L9 11L13 15L16 12L20 16 M15 8.5V8.6',
        'kabar' => 'M4 10V14H7L15 19V5L7 10Z M18 9Q20 12 18 15',
        'saya' => 'M12 4A4 4 0 1 1 12 12A4 4 0 1 1 12 4 M4 20Q12 12 20 20',
        'kartu' => 'M3 6H21V18H3Z M7 10H8 M7 14H11 M14 9H18V13H14Z',
        'latihan' => 'M5 5H19V20H5Z M9 3V7 M15 3V7 M8.5 13.5L11 16L15.5 11.5',
        'lanjut' => 'M9 5L16 12L9 19',
        'keluar' => 'M14 4H5V20H14 M10 12H21 M17 8L21 12L17 16',
        'kembali' => 'M15 5L8 12L15 19',
        'silang' => 'M6 6L18 18M18 6L6 18',
    ][$nama];
@endphp

<svg {{ $attributes->merge(['class' => 'size-6 flex-none']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $garis }}"/></svg>
