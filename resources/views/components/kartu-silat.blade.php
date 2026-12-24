@props(['member', 'sabuk', 'qr' => null, 'foto' => null])

{{-- BR-57: Kartu Siswa dan Kartu Tanda Warga. Satu SVG, jadi yang tampil di
     layar sama persis dengan gambar yang diunduh, 1000 x 625.
     Kartu Siswa berwarna sabuk yang sedang dipakai, Kartu Tanda Warga merah. --}}
@php
    $warga = $member->berkartuWarga();
    $judul = $warga ? 'Kartu Tanda Warga' : 'Kartu Siswa';
    // latar terang, tengah, gelap, tulisan, label, garis, sabuk, tepi sabuk, bingkai foto, bayangan orang
    [$c1, $c2, $c3, $tinta, $label, $garis, $ikat, $tepi, $bingkai, $orang] = $warga
        ? ['#c4121c', '#980c17', '#4c0510', '#ffffff', '#ffd9a0', '#ff6a55', '#f5b14c', '#f5b14c', '#e01b22', '#7d0a13']
        : [
            1 => ['#3a4468', '#232b47', '#0c0f1d', '#ffffff', '#c6d3fb', '#8fa2d8', '#101117', '#aebce8', '#55628f', '#232b47'],
            2 => ['#ffe07a', '#ffcc3d', '#eda51a', '#1d1405', '#573a00', '#a86f00', '#ffd23f', '#3a2800', '#fff1bd', '#b98510'],
            3 => ['#ffb061', '#fb8f3a', '#e8701f', '#1f0d02', '#481d00', '#a34408', '#ff8a2b', '#3a1500', '#ffd9b5', '#b75112'],
        ][min(3, $member->tingkatan_urutan)];
    $nama = $member->user->nama;
    // Nama panjang dibagi dua baris di spasi yang paling dekat ke tengah.
    $baris = [$nama];
    if (mb_strlen($nama) > 21 && str_contains($nama, ' ')) {
        $kata = explode(' ', $nama);
        $potong = collect(range(1, count($kata) - 1))->sortBy(fn (int $i): int => abs(mb_strlen(implode(' ', array_slice($kata, 0, $i))) - intdiv(mb_strlen($nama), 2)))->first();
        $baris = [implode(' ', array_slice($kata, 0, $potong)), implode(' ', array_slice($kata, $potong))];
    }
    $besar = min(count($baris) > 1 ? 44 : 50, (int) floor(1020 / max(array_map(mb_strlen(...), $baris))));
    $tanggal = $member->tanggal_naik_warga?->translatedFormat('j F Y');
    $kolom = $warga
        ? ['NIW' => $member->no_warga ?? 'Belum diisi', 'Kedudukan' => $member->kedudukan(), 'Pengesahan' => $tanggal ?? 'Belum dicatat']
        : ['Nomor induk' => $member->nia, 'Sabuk' => [1 => 'Hitam polos', 2 => 'Kuning', 3 => 'Oren'][$member->tingkatan_urutan] ?? $member->labelTingkatan(), 'Ranting' => $member->ranting?->nama ?? 'Belum ditentukan'];
    [$atas, $tengah, $bawah] = array_keys($kolom);
    $gelombang = collect(range(0, 15))->map(function (int $i): string {
        $y = 120 + $i * 40;

        return "M-20 {$y}C180 ".($y - 90 - $i * 3).' 330 '.($y + 70).' 560 '.($y - 10).'S860 '.($y - 130 + $i * 6).' 1020 '.($y - 40);
    })->implode('');
    $id = 'kartu'.$member->id.$member->tingkatan_urutan;
    $dibaca = $judul.'. Nama: '.$nama.'. '.collect($kolom)->map(fn (string $isi, string $n): string => $n.': '.$isi)->implode('. ').'.';
@endphp

<svg {{ $attributes->merge(['class' => 'block h-auto w-full rounded-[4.4%/7%]']) }} viewBox="0 0 1000 625" role="img" aria-label="{{ $dibaca }}" xmlns="http://www.w3.org/2000/svg" font-family="Inter, 'Inter Fallback', sans-serif" fill="{{ $tinta }}">
    <defs>
        <linearGradient id="{{ $id }}-latar" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="{{ $c1 }}" /><stop offset=".55" stop-color="{{ $c2 }}" /><stop offset="1" stop-color="{{ $c3 }}" />
        </linearGradient>
        <clipPath id="{{ $id }}-foto"><path d="M716 176H936A20 20 0 0 1 956 196V521A56 56 0 0 1 900 577H716A20 20 0 0 1 696 557V196A20 20 0 0 1 716 176Z" /></clipPath>
    </defs>

    <rect width="1000" height="625" fill="url(#{{ $id }}-latar)" />
    <path d="{{ $gelombang }}" fill="none" stroke="{{ $garis }}" stroke-opacity=".22" stroke-width="2" />
    <image href="{{ $sabuk['gambar'] }}" x="300" y="215" width="430" height="326" opacity="{{ $warga ? '.13' : '.24' }}" />

    <path d="M0 0H1000V112L0 142Z" fill="#17060a" />
    @if ($warga)
        <path d="M0 142L1000 112V120L0 150Z" fill="{{ $ikat }}" />
    @else
        {{-- Sabuk yang melingkari kartu, dengan simpul dan dua ujungnya. --}}
        <g fill="{{ $ikat }}" stroke="{{ $tepi }}" stroke-width="3" stroke-linejoin="round">
            <path d="M-6 130L1006 100V126L-6 156Z" />
            <g transform="translate(-186 6)">
                <path d="M790 118L754 172L779 184L808 130Z" /><path d="M806 118L832 170L857 159L828 114Z" />
                <path d="M782 98L830 94L838 132L788 139Z" />
            </g>
        </g>
    @endif
    <image href="{{ asset('gambar/logo.webp') }}" x="40" y="16" width="118" height="104" />
    <text x="180" y="66" font-size="46" font-weight="700" fill="#fff">{{ $judul }}</text>
    <text x="180" y="104" font-size="28" font-weight="600" fill="#ffd9a0">Pertalian Silat Harimau Asa</text>

    <g font-size="30" font-weight="600" fill="{{ $label }}">
        <text x="44" y="190">{{ $atas }}</text><text x="44" y="296">Nama</text><text x="44" y="436">{{ $tengah }}</text><text x="44" y="531">{{ $bawah }}</text>
    </g>
    <g font-weight="700">
        <text x="44" y="242" font-size="54" style="font-variant-numeric: tabular-nums">{{ $kolom[$atas] }}</text>
        @foreach ($baris as $i => $isi)
            <text x="44" y="{{ 345 + $i * 46 }}" font-size="{{ $besar }}">{{ $isi }}</text>
        @endforeach
        <text x="44" y="479" font-size="40">{{ $kolom[$tengah] }}</text>
        <text x="44" y="576" font-size="40">{{ $kolom[$bawah] }}</text>
    </g>

    @if ($qr)
        <rect x="498" y="407" width="170" height="170" rx="16" fill="#fff" />
        <image href="{{ $qr }}" x="504" y="413" width="158" height="158" />
    @endif

    <g clip-path="url(#{{ $id }}-foto)">
        <rect x="696" y="176" width="260" height="401" fill="{{ $bingkai }}" />
        @if ($foto)
            <image href="{{ $foto }}" x="696" y="176" width="260" height="401" preserveAspectRatio="xMidYMin slice" />
        @else
            <circle cx="826" cy="332" r="58" fill="{{ $orang }}" /><path d="M706 577C706 470 764 414 826 414S946 470 946 577Z" fill="{{ $orang }}" />
        @endif
    </g>
</svg>
