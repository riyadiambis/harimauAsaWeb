@php
    $rupiah = fn (int $n): string => ($n < 0 ? '-' : '').'Rp'.number_format(abs($n), 0, ',', '.');
@endphp

<x-layout.portal judul="Laporan kas" aktif="kas">
    <x-kepala-portal judul="Laporan kas" :pengantar="'Uang perguruan '.$label.'.'" :kembali="route('profil-saya')" />

    <x-lembar class="flex flex-col gap-5">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div class="flex grow flex-col gap-1.5 md:grow-0">
                <label for="triwulan" class="text-label font-semibold">Masa</label>
                <select id="triwulan" name="triwulan" class="h-14 rounded-kontrol border-2 border-line-kontrol bg-surface px-4 text-isi">
                    @foreach ([1 => 'Januari sampai Maret', 2 => 'April sampai Juni', 3 => 'Juli sampai September', 4 => 'Oktober sampai Desember'] as $n => $nama)
                        <option value="{{ $n }}" @selected($n === $triwulan)>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-col gap-1.5">
                <label for="tahun" class="text-label font-semibold">Tahun</label>
                <select id="tahun" name="tahun" class="h-14 rounded-kontrol border-2 border-line-kontrol bg-surface px-4 text-isi">
                    @foreach ($tahunAda as $t)
                        <option value="{{ $t }}" @selected($t === $tahun)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <x-tombol jenis="gelap">Lihat</x-tombol>
        </form>

        <div class="grid items-start gap-5 md:grid-cols-2">
            <section aria-labelledby="judul-arus" class="rounded-lembar bg-nila p-7 text-surface">
                <h2 id="judul-arus" class="text-awan">Sisa uang kas</h2>
                <p data-hitung class="font-judul text-[clamp(40px,5vw,60px)] leading-tight font-bold">{{ $rupiah($arus['akhir']) }}</p>
                <dl class="mt-4">
                    <div class="flex justify-between gap-4 border-b border-panel-aktif py-3"><dt>Sisa sebelumnya</dt><dd class="flex-none font-bold">{{ $rupiah($arus['awal']) }}</dd></div>
                    @foreach ($arus['masuk'] as $nama => $n)
                        <div class="flex justify-between gap-4 border-b border-panel-aktif py-3"><dt>{{ $nama }}</dt><dd class="flex-none font-bold">+ {{ $rupiah($n) }}</dd></div>
                    @endforeach
                    @foreach ($arus['keluar'] as $nama => $n)
                        <div class="flex justify-between gap-4 border-b border-panel-aktif py-3"><dt>{{ $nama }}</dt><dd class="flex-none font-bold">- {{ $rupiah($n) }}</dd></div>
                    @endforeach
                </dl>
                @if ($cocok)
                    <p class="mt-4 text-awan">Terakhir dicocokkan dengan rekening {{ $cocok->created_at->translatedFormat('j F Y') }}{{ ($cocok->after['selisih'] ?? 0) === 0 ? ', cocok.' : ', selisih '.$rupiah($cocok->after['selisih']).'.' }}</p>
                @endif
            </section>

            <section aria-labelledby="judul-tagihan" class="rounded-kartu bg-surface p-6">
                <h2 id="judul-tagihan" class="font-judul text-[24px] font-bold">Tagihan masa ini</h2>
                @if ($tagihan->isEmpty())
                    <p class="mt-2 text-ink-muted">Tidak ada tagihan yang terbit di masa ini.</p>
                @else
                    <ul class="mt-2">
                        @foreach ($tagihan as $b)
                            <li class="flex justify-between gap-4 border-line py-3 not-last:border-b">
                                <span><span class="block font-bold">{{ $b['bulan'] }}</span><span class="block text-label text-ink-muted">{{ $b['lunas'] }} dari {{ $b['tagihan'] }} sudah bayar</span></span>
                                <span class="flex-none font-bold">{{ $rupiah($b['terbayar']) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </x-lembar>
</x-layout.portal>
