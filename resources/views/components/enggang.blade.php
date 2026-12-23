{{-- Sepasang burung enggang melintas sesekali. Hiasan, dan hanya terbang kalau
     gerak diizinkan (.gerak di <html>). --}}
<div aria-hidden="true" {{ $attributes->merge(['class' => 'enggang']) }}>
    @foreach (['', 'enggang-kecil'] as $ukuran)
        <svg viewBox="0 0 200 120" class="{{ $ukuran }}">
            <path class="sayap-jauh" fill="#1d3576" d="M112 58C104 34 84 12 58 4c4 12 4 20 1 28 5 10 15 22 27 28Z"/>
            <path fill="#eef2ff" d="M62 60 6 50l10 11L4 72l58 0Z"/><path fill="#080f2c" d="m34 55-12-2 4 16 12 2Z"/>
            <path fill="#080f2c" d="M52 60c14-10 40-14 62-8 12 3 24-2 32-6 8-3 16 0 17 7 1 6-5 10-12 11-14 3-22 10-40 13-24 4-46-5-59-17Z"/>
            <path fill="#f2913d" d="M160 47c12-2 24 3 32 14-10-3-20-3-31-1Z"/><path fill="#d8452e" d="M154 45c3-9 13-12 23-7l5 6c-8-1-14 0-20 5Z"/>
            <circle cx="153" cy="51" r="2.6" fill="#ffe0b0"/>
            <path class="sayap" fill="#0f1b47" d="M118 58C112 30 92 4 62-6c5 14 4 24 1 32 3 14 13 28 29 36Z"/>
        </svg>
    @endforeach
</div>
