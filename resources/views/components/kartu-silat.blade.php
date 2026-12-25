@props(['member', 'qr' => null, 'foto' => null])

{{-- BR-57 dan BR-63: Kartu Tanda Warga. Satu SVG 1000 x 625, jadi yang tampil
     sama persis dengan gambar yang diunduh. Semua Warga berkartu sama,
     tingkatnya hanya terbaca dari sabuk dan garis di ujungnya. --}}
@php
    $emas = '#f7c566';
    $rupa = [
        'latar' => ['#d8161f', '#a50d18', '#55060f'], 'loreng' => '#3d030a',
        'sabuk' => [5 => '#7a0a16', 6 => '#f5f4ef'][$member->tingkatan_urutan] ?? '#d8161f',
        'garis' => $member->tingkatan_urutan === 6 ? '#b8780f' : $emas,
        'label' => '#ffe0a6', 'foto' => ['#ef2a31', '#8d0c16'], 'orang' => '#5e0710',
    ];

    $judul = 'Kartu Tanda Warga';
    $kolom = ['NIW' => $member->no_warga ?? 'Belum diisi', 'Kedudukan' => $member->kedudukan(), 'Pengesahan' => $member->tanggal_naik_warga?->translatedFormat('j F Y') ?? 'Belum dicatat'];
    [$atas, $tengah, $bawah] = array_keys($kolom);

    // Nama yang panjang dibagi dua baris.
    $nama = $member->user->nama;
    $baris = [$nama];
    if (mb_strlen($nama) > 20 && str_contains($nama, ' ')) {
        $kata = explode(' ', $nama);
        $bagi = fn (int $i): array => [implode(' ', array_slice($kata, 0, $i)), implode(' ', array_slice($kata, $i))];
        $baris = $bagi(collect(range(1, count($kata) - 1))->sortBy(fn (int $i): int => max(array_map(mb_strlen(...), $bagi($i))))->first());
    }
    $besar = min(count($baris) > 1 ? 46 : 54, (int) floor(1060 / max(array_map(mb_strlen(...), $baris))));
    $dibaca = "{$judul}. Nama: {$nama}. ".collect($kolom)->map(fn (string $isi, string $n): string => "{$n}: {$isi}")->implode('. ').'.';

    // Loreng: goresan meruncing dari kedua sisi kartu.
    $loreng = collect([
        [0, 168, 210, 34, 44], [0, 262, 150, 46, 40], [0, 352, 240, 30, 46], [0, 446, 170, 42, 40], [0, 536, 260, 22, 48],
        [1000, 150, -230, 40, 46], [1000, 246, -170, 34, 42], [1000, 340, -260, 44, 48], [1000, 440, -180, 30, 42], [1000, 530, -280, 26, 50],
    ])->map(fn (array $g): string => "M{$g[0]} {$g[1]}q".intdiv($g[2], 3).' '.intdiv($g[3], 2)." {$g[2]} {$g[3]}q".intdiv(-$g[2], 2).' '.intdiv($g[4] - $g[3], 3).' '.(-$g[2]).' '.($g[4] - $g[3]).'z')->implode('');

    // Bingkai segi enam dari lambang.
    $bingkai = 'M826 168L962 240V508L826 580L690 508V240Z';
    $id = 'kartu'.$member->id.$member->tingkatan_urutan;
@endphp

<svg {{ $attributes->merge(['class' => 'block h-auto w-full rounded-[4.4%/7%]']) }} viewBox="0 0 1000 625" role="img" aria-label="{{ $dibaca }}" xmlns="http://www.w3.org/2000/svg" style="font-family: var(--font-sans)" fill="#fff">
    <defs>
        <linearGradient id="{{ $id }}-latar" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="{{ $rupa['latar'][0] }}" /><stop offset=".5" stop-color="{{ $rupa['latar'][1] }}" /><stop offset="1" stop-color="{{ $rupa['latar'][2] }}" />
        </linearGradient>
        <linearGradient id="{{ $id }}-foto" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="{{ $rupa['foto'][0] }}" /><stop offset="1" stop-color="{{ $rupa['foto'][1] }}" /></linearGradient>
        <clipPath id="{{ $id }}-potong"><path d="{{ $bingkai }}" /></clipPath>
    </defs>

    <rect width="1000" height="625" fill="url(#{{ $id }}-latar)" />
    <path d="{{ $loreng }}" fill="{{ $rupa['loreng'] }}" opacity=".5" />

    <path d="M0 0H1000V104L0 134Z" fill="#12060a" />
    <image href="{{ asset('gambar/logo.webp') }}" x="40" y="13" width="118" height="104" />
    <text x="180" y="64" font-size="50" font-weight="700" fill="{{ $emas }}">{{ $judul }}</text>
    <text x="180" y="101" font-size="28" font-weight="600" fill="#fff">Pertalian Silat Harimau Asa</text>

    {{-- Sabuk dan simpulnya. Garis di ujungnya menghitung tingkat Warga. --}}
    <g fill="{{ $rupa['sabuk'] }}" stroke="{{ $emas }}" stroke-width="3" stroke-linejoin="round">
        <path d="M-6 122L1006 92V120L-6 150Z" />
        <g transform="translate(16 -8)">
            <path d="M790 118L748 184L776 198L808 130Z" /><path d="M806 118L838 182L866 168L828 114Z" />
            <path d="M780 98L832 94L840 134L786 141Z" />
        </g>
        @for ($i = 0; $i < max(1, $member->tingkatan_urutan - 3); $i++)
            <path d="M{{ 912 + $i * 24 }} 93.5V122.5" stroke="{{ $rupa['garis'] }}" stroke-width="9" />
        @endfor
    </g>

    <g font-size="29" font-weight="600" fill="{{ $rupa['label'] }}">
        <text x="48" y="190">{{ $atas }}</text><text x="48" y="288">Nama</text><text x="48" y="432">{{ $tengah }}</text><text x="48" y="525">{{ $bawah }}</text>
    </g>
    <g font-weight="700">
        <text x="48" y="242" font-size="54" style="font-variant-numeric: tabular-nums">{{ $kolom[$atas] }}</text>
        @foreach ($baris as $i => $isi)
            <text x="48" y="{{ (count($baris) === 1 ? 342 : 336) + $i * 46 }}" font-size="{{ $besar }}">{{ $isi }}</text>
        @endforeach
        <text x="48" y="475" font-size="40">{{ $kolom[$tengah] }}</text>
        <text x="48" y="568" font-size="40">{{ $kolom[$bawah] }}</text>
    </g>

    @if ($qr)
        <rect x="486" y="420" width="164" height="164" rx="14" fill="#fff" stroke="{{ $emas }}" stroke-width="5" />
        <image href="{{ $qr }}" x="492" y="426" width="152" height="152" />
    @endif

    <path d="{{ $bingkai }}" fill="none" stroke="#12060a" stroke-width="30" stroke-linejoin="round" />
    <g clip-path="url(#{{ $id }}-potong)">
        <rect x="690" y="168" width="272" height="412" fill="url(#{{ $id }}-foto)" />
        @if ($foto)
            <image href="{{ $foto }}" x="690" y="168" width="272" height="419" preserveAspectRatio="xMidYMin slice" />
        @else
            <g fill="{{ $rupa['orang'] }}"><circle cx="826" cy="336" r="58" /><path d="M700 590C700 476 762 418 826 418S952 476 952 590Z" /></g>
        @endif
    </g>
    <path d="{{ $bingkai }}" fill="none" stroke="{{ $emas }}" stroke-width="9" stroke-linejoin="round" />
</svg>
