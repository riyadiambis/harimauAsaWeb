@props(['member', 'sabuk', 'qr' => null, 'foto' => null])

{{-- BR-57: Kartu Tanda Warga. Satu SVG 1000 x 625, sama persis dengan gambar
     yang diunduh. Tiap tingkat berbeda: merah menyala, merah tua, lalu hitam
     dengan harimau dan sabuk putih. Garis emas di sabuk menghitung tingkatnya. --}}
@php
    $nama = $member->user->nama;
    $tingkat = max(1, min(3, $member->tingkatan_urutan - 3));
    [$c1, $c2, $c3, $loreng, $ikat] = [
        1 => ['#d8161f', '#a50d18', '#55060f', '#3d030a', '#d8161f'],
        2 => ['#8f0f1d', '#5f0813', '#250207', '#160104', '#8f0f1d'],
        3 => ['#363944', '#191a20', '#050506', '#000000', '#f5f4ef'],
    ][$tingkat];
    $emas = '#f7c566';

    // Ruang nama berhenti sebelum harimaunya, jadi yang panjang dibagi dua.
    $baris = [$nama];
    if (mb_strlen($nama) > 14 && str_contains($nama, ' ')) {
        $kata = explode(' ', $nama);
        $potong = collect(range(1, count($kata) - 1))->sortBy(fn (int $i): int => max(mb_strlen(implode(' ', array_slice($kata, 0, $i))), mb_strlen(implode(' ', array_slice($kata, $i)))))->first();
        $baris = [implode(' ', array_slice($kata, 0, $potong)), implode(' ', array_slice($kata, $potong))];
    }
    $besar = min(46, (int) floor(620 / max(array_map(mb_strlen(...), $baris))));
    $niw = $member->no_warga ?? 'Belum diisi';
    $tanggal = $member->tanggal_naik_warga?->translatedFormat('j F Y') ?? 'Belum dicatat';
    $dibaca = "Kartu Tanda Warga. Nama: {$nama}. NIW: {$niw}. Kedudukan: {$member->kedudukan()}. Pengesahan: {$tanggal}.";

    // Loreng: goresan meruncing dari kedua sisi kartu.
    $gores = fn (int $x, int $y, int $p, int $t, int $l): string => "M{$x} {$y}q".intdiv($p, 3).' '.intdiv($t, 2).' '.$p.' '.$t.'q'.intdiv(-$p, 2).' '.intdiv($l - $t, 3).' '.(-$p).' '.($l - $t).'z';
    $garisLoreng = collect([
        [0, 168, 210, 34, 44], [0, 262, 150, 46, 40], [0, 352, 240, 30, 46], [0, 446, 170, 42, 40], [0, 536, 260, 22, 48],
        [1000, 150, -230, 40, 46], [1000, 246, -170, 34, 42], [1000, 340, -260, 44, 48], [1000, 440, -180, 30, 42], [1000, 530, -280, 26, 50],
    ])->map(fn (array $g): string => $gores(...$g))->implode('');
    $segi = 'M826 168L962 240V508L826 580L690 508V240Z';
    $id = 'warga'.$member->id.$tingkat;
@endphp

<svg {{ $attributes->merge(['class' => 'block h-auto w-full rounded-[4.4%/7%]']) }} viewBox="0 0 1000 625" role="img" aria-label="{{ $dibaca }}" xmlns="http://www.w3.org/2000/svg" font-family="Inter, 'Inter Fallback', sans-serif" fill="#fff">
    <defs>
        <linearGradient id="{{ $id }}-latar" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="{{ $c1 }}" /><stop offset=".5" stop-color="{{ $c2 }}" /><stop offset="1" stop-color="{{ $c3 }}" />
        </linearGradient>
        <radialGradient id="{{ $id }}-bulan">
            <stop offset="0" stop-color="#ffe9b0" /><stop offset=".62" stop-color="{{ $emas }}" /><stop offset="1" stop-color="#d98b24" />
        </radialGradient>
        <radialGradient id="{{ $id }}-sinar">
            <stop offset=".5" stop-color="{{ $emas }}" stop-opacity=".5" /><stop offset="1" stop-color="{{ $emas }}" stop-opacity="0" />
        </radialGradient>
        <linearGradient id="{{ $id }}-foto" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ef2a31" /><stop offset="1" stop-color="#8d0c16" /></linearGradient>
        <clipPath id="{{ $id }}-segi"><path d="{{ $segi }}" /></clipPath>
    </defs>

    <rect width="1000" height="625" fill="url(#{{ $id }}-latar)" />
    <path d="{{ $garisLoreng }}" fill="{{ $loreng }}" opacity=".5" />

    <circle cx="552" cy="282" r="190" fill="url(#{{ $id }}-sinar)" />
    <circle cx="552" cy="282" r="118" fill="url(#{{ $id }}-bulan)" />
    <ellipse cx="556" cy="398" rx="134" ry="12" fill="#12060a" opacity=".5" />
    <image href="{{ asset('gambar/kartu-harimau'.($tingkat + 3).'.webp') }}" x="388" y="160" width="330" height="250" />

    <path d="M0 0H1000V104L0 134Z" fill="#12060a" />
    <image href="{{ asset('gambar/logo.webp') }}" x="40" y="13" width="118" height="104" />
    <text x="180" y="64" font-size="50" font-weight="700" fill="{{ $emas }}">Kartu Tanda Warga</text>
    <text x="180" y="101" font-size="28" font-weight="600">Pertalian Silat Harimau Asa</text>

    {{-- Sabuk dan simpulnya, dengan satu garis emas untuk tiap tingkat. --}}
    <g fill="{{ $ikat }}" stroke="{{ $emas }}" stroke-width="3" stroke-linejoin="round">
        <path d="M-6 122L1006 92V120L-6 150Z" />
        <g transform="translate(16 -8)">
            <path d="M790 118L748 184L776 198L808 130Z" /><path d="M806 118L838 182L866 168L828 114Z" />
            <path d="M780 98L832 94L840 134L786 141Z" />
        </g>
        @for ($i = 0; $i < $tingkat; $i++)
            <path d="M{{ 912 + $i * 24 }} 93.5V122.5" stroke="{{ $tingkat === 3 ? '#b8780f' : $emas }}" stroke-width="9" />
        @endfor
    </g>

    <g font-size="29" font-weight="600" fill="#ffe0a6">
        <text x="48" y="190">NIW</text><text x="48" y="288">Nama</text><text x="48" y="432">Kedudukan</text><text x="48" y="525">Pengesahan</text>
    </g>
    <g font-weight="700">
        <text x="48" y="242" font-size="54" style="font-variant-numeric: tabular-nums">{{ $niw }}</text>
        @foreach ($baris as $i => $isi)
            <text x="48" y="{{ 336 + $i * 46 }}" font-size="{{ $besar }}">{{ $isi }}</text>
        @endforeach
        <text x="48" y="475" font-size="40">{{ $member->kedudukan() }}</text>
        <text x="48" y="568" font-size="40">{{ $tanggal }}</text>
    </g>

    @if ($qr)
        <rect x="486" y="420" width="164" height="164" rx="14" stroke="{{ $emas }}" stroke-width="5" />
        <image href="{{ $qr }}" x="492" y="426" width="152" height="152" />
    @endif

    <path d="{{ $segi }}" fill="none" stroke="#12060a" stroke-width="30" stroke-linejoin="round" />
    <g clip-path="url(#{{ $id }}-segi)">
        <rect x="690" y="168" width="272" height="412" fill="url(#{{ $id }}-foto)" />
        @if ($foto)
            <image href="{{ $foto }}" x="690" y="168" width="272" height="419" preserveAspectRatio="xMidYMin slice" />
        @else
            <circle cx="826" cy="336" r="58" fill="#5e0710" /><path d="M700 590C700 476 762 418 826 418S952 476 952 590Z" fill="#5e0710" />
        @endif
    </g>
    <path d="{{ $segi }}" fill="none" stroke="{{ $emas }}" stroke-width="9" stroke-linejoin="round" />
</svg>
