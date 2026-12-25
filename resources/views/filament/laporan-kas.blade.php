@php
    $rupiah = fn (int $n): string => ($n < 0 ? '-' : '').'Rp'.number_format(abs($n), 0, ',', '.');
@endphp

{{-- Gaya ditulis di sini karena panel Filament tidak memuat Tailwind aplikasi. --}}
<x-filament-panels::page>
    <style>
        .lap{display:grid;grid-template-columns:minmax(0,1fr);gap:24px;font-size:16px;line-height:1.5}
        .lap-pilih{display:flex;flex-wrap:wrap;gap:12px}
        .lap-pilih select{max-width:100%;min-height:48px;padding:0 40px 0 16px;border-radius:12px;border:1px solid #7587b5;background-color:transparent;font-size:16px}
        .lap-dua{display:grid;gap:24px;grid-template-columns:repeat(auto-fit,minmax(min(100%,340px),1fr))}.lap-dua>*{min-width:0}
        .lap table{width:100%;border-collapse:collapse}
        .lap th,.lap td{padding:12px 8px;text-align:left;border-bottom:1px solid rgb(117 135 181/.35);vertical-align:top}
        .lap .angka{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
        .lap .total>*{font-weight:700}
        .lap a{display:inline-flex;align-items:center;min-height:48px;font-weight:700;text-decoration:underline;text-underline-offset:4px}
        @media(max-width:700px){
            .lap .tumpuk thead{display:none}
            .lap .tumpuk tr{display:block;padding:12px 0;border-bottom:1px solid rgb(117 135 181/.35)}
            .lap .tumpuk td{display:flex;justify-content:space-between;gap:16px;border:0;padding:4px 0;text-align:right;white-space:normal}
            .lap .tumpuk td::before{content:attr(data-label);text-align:left;flex:none}
            .lap .tumpuk td:first-child{font-weight:700;text-align:left}
            .lap .tumpuk td:first-child::before{content:none}
        }
    </style>

    <div class="lap">
        <div class="lap-pilih">
            <label><span class="fi-sr-only">Tahun</span>
                <select wire:model.live="tahun" aria-label="Tahun">
                    @foreach ($tahunAda as $t)<option value="{{ $t }}">{{ $t }}</option>@endforeach
                </select>
            </label>
            <label>
                <select wire:model.live="triwulan" aria-label="Triwulan">
                    @foreach ([1 => 'Januari sampai Maret', 2 => 'April sampai Juni', 3 => 'Juli sampai September', 4 => 'Oktober sampai Desember'] as $n => $nama)
                        <option value="{{ $n }}">{{ $nama }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <div class="lap-dua">
            <x-filament::section heading="Arus uang" description="Isi kantong ditambah uang tunai yang masih dipegang Sekben.">
                <table>
                    <tr class="total"><td>Dana awal</td><td class="angka">{{ $rupiah($arus['awal']) }}</td></tr>
                    @foreach ($arus['masuk'] as $nama => $n)
                        <tr><td>{{ $nama }}</td><td class="angka">+ {{ $rupiah($n) }}</td></tr>
                    @endforeach
                    @foreach ($arus['keluar'] as $nama => $n)
                        <tr><td>{{ $nama }}</td><td class="angka">- {{ $rupiah($n) }}</td></tr>
                    @endforeach
                    <tr class="total"><td>Dana akhir</td><td class="angka">{{ $rupiah($arus['akhir']) }}</td></tr>
                </table>
            </x-filament::section>

            <x-filament::section heading="Pencocokan dengan kantong" description="Lima yang terakhir. Tombolnya ada di menu Buku kas.">
                @forelse ($pencocokan as $p)
                    <p style="padding:12px 0;border-bottom:1px solid rgb(117 135 181/.35)">
                        <strong>{{ ($p->after['selisih'] ?? 0) === 0 ? 'Cocok' : 'Selisih '.$rupiah($p->after['selisih']) }}</strong><br>
                        {{ $p->created_at->translatedFormat('j F Y, H:i') }}, kantong {{ $rupiah($p->after['saldo_kantong'] ?? 0) }}{{ $p->actor ? ', oleh '.$p->actor->nama : '' }}
                    </p>
                @empty
                    <p>Belum pernah dicocokkan. Lakukan minimal sebulan sekali.</p>
                @endforelse
            </x-filament::section>
        </div>

        <x-filament::section heading="Tagihan" :description="$laporan->label()">
            @if ($tagihan->isEmpty())
                <p>Tidak ada tagihan yang terbit di masa ini.</p>
            @else
                <table class="tumpuk">
                    <thead><tr><th>Untuk</th><th class="angka">Sudah bayar</th><th class="angka">Nilai tagihan</th><th class="angka">Terbayar</th><th class="angka">Belum terbayar</th></tr></thead>
                    <tbody>
                        @foreach ($tagihan as $b)
                            <tr>
                                <td data-label="Untuk">{{ $b['bulan'] }}</td>
                                <td data-label="Sudah bayar" class="angka">{{ $b['lunas'] }} dari {{ $b['tagihan'] }}</td>
                                <td data-label="Nilai tagihan" class="angka">{{ $rupiah($b['nominal']) }}</td>
                                <td data-label="Terbayar" class="angka">{{ $rupiah($b['terbayar']) }}</td>
                                <td data-label="Belum terbayar" class="angka">{{ $rupiah($b['belum']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-filament::section>

        <x-filament::section heading="Belum membayar" description="Per hari ini, semua bulan dan kumpulan.">
            @if ($penunggak->isEmpty())
                <p>Semua tagihan sudah dibayar atau sedang diperiksa.</p>
            @else
                <table class="tumpuk">
                    <thead><tr><th>Nama</th><th>Untuk</th><th class="angka">Total</th>@if ($bolehMenagih)<th>Ingatkan</th>@endif</tr></thead>
                    <tbody>
                        @foreach ($penunggak as $p)
                            <tr>
                                <td>{{ $p['nama'] }}</td>
                                <td data-label="Untuk">{{ $p['untuk'] }}</td>
                                <td data-label="Total" class="angka">{{ $rupiah($p['total']) }}</td>
                                @if ($bolehMenagih)
                                    <td data-label="Ingatkan">
                                        @if ($tautan = \App\Filament\Pages\LaporanKas::tautanTagih($p))
                                            <a href="{{ $tautan }}" target="_blank" rel="noopener">Buka WhatsApp</a>
                                        @else
                                            Nomornya belum ada
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
