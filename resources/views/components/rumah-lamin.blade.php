@props(['jendela', 'tahun', 'dipilih' => null])

{{-- Rumah lamin: satu jendela untuk satu bulan, menyala kalau kasnya lunas.
     Warnanya bukan satu-satunya penanda, tiap jendela punya keterangan. --}}
<div data-lamin class="px-[2%] pt-3.5">
    <div class="relative">
        <svg viewBox="0 0 1000 120" preserveAspectRatio="none" aria-hidden="true" class="block h-[54px] w-full md:h-[78px]">
            <path d="M0 120 L90 22 H910 L1000 120Z" class="fill-panel-aktif"/>
            <path d="M90 22H910" class="stroke-line-kontrol" stroke-width="5"/>
        </svg>
        <svg viewBox="0 0 34 40" aria-hidden="true" class="absolute -top-3 left-[7%] h-10 w-[34px] fill-action"><path d="M34 34 Q8 34 3 2 Q14 20 34 26Z"/></svg>
        <svg viewBox="0 0 34 40" aria-hidden="true" class="absolute -top-3 right-[7%] h-10 w-[34px] -scale-x-100 fill-action"><path d="M34 34 Q8 34 3 2 Q14 20 34 26Z"/></svg>
    </div>

    <ul aria-label="Kas tahun {{ $tahun }}" class="mx-[4%] grid grid-cols-6 gap-x-1.5 gap-y-2.5 bg-panel px-[3%] pt-3.5 pb-2.5 md:grid-cols-12">
        @foreach ($jendela as $j)
            @php($aktif = $j['tagihan'] && $dipilih?->is($j['tagihan']))
            <li>
                <{{ $j['tagihan'] ? 'a' : 'div' }}
                    @if ($j['tagihan'])
                        href="{{ route('kas', ['tahun' => $tahun, 'tagihan' => $j['tagihan']->id]) }}"
                        @if ($aktif) aria-current="true" @endif
                    @endif
                    class="flex min-h-12 flex-col items-center gap-1 rounded-[10px] px-0.5 pt-1.5 pb-1 {{ $aktif ? 'bg-panel-aktif' : '' }}"
                >
                    <svg viewBox="0 0 36 46" aria-hidden="true" class="h-11 w-full max-w-[38px]">
                        @switch($j['keadaan'])
                            @case('lunas')
                                <rect x="2" y="2" width="32" height="42" rx="5" class="fill-action"/>
                                <path data-lampu d="M5 5H17V41H5Z M19 5H31V41H19Z" class="fill-lampu"/>
                                @break
                            @case('diperiksa')
                                <rect x="2" y="2" width="32" height="42" rx="5" class="fill-malam stroke-action" stroke-width="2.5"/>
                                <path data-lampu d="M5 5H17V41H5Z" class="fill-lampu"/>
                                @break
                            @case('belum')
                                <rect x="2" y="2" width="32" height="42" rx="5" class="fill-malam stroke-action" stroke-width="2.5"/>
                                <path data-lampu d="M18 12V26M18 34V34.5" class="stroke-senja" stroke-width="4" stroke-linecap="round"/>
                                @break
                            @default
                                <rect x="2" y="2" width="32" height="42" rx="5" class="fill-none stroke-line-kontrol" stroke-width="2.5" stroke-dasharray="4 4"/>
                        @endswitch
                    </svg>
                    <span class="text-label font-semibold" aria-hidden="true">{{ mb_substr($j['bulan'], 0, 3) }}</span>
                    <span class="sr-only">{{ $j['bulan'] }}: {{ ['lunas' => 'lunas', 'diperiksa' => 'bukti sedang diperiksa', 'belum' => 'belum dibayar', 'kosong' => ''][$j['keadaan']] }} {{ $j['keterangan'] }}</span>
                </{{ $j['tagihan'] ? 'a' : 'div' }}>
            </li>
        @endforeach
    </ul>

    <div class="mx-[2.5%] h-[9px] rounded-[3px] bg-dalam"></div>
    <svg viewBox="0 0 1000 40" preserveAspectRatio="none" aria-hidden="true" class="block h-[26px] w-full"><path d="M80 0V40M220 0V40M360 0V40M500 0V40M640 0V40M780 0V40M920 0V40" class="stroke-dalam" stroke-width="12"/></svg>
</div>
