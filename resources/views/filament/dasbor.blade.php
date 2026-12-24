@php
    use function Filament\Support\generate_href_html;

    $rupiah = fn (int $n): string => ($n < 0 ? '-' : '').'Rp'.number_format(abs($n), 0, ',', '.');
@endphp

<x-filament-panels::page>
    <div class="flex flex-col gap-8">
        <header class="relative isolate overflow-hidden rounded-kartu bg-nila px-6 py-7 text-surface md:px-9 md:py-9">
            <img src="{{ asset('gambar/lembah-kosong.svg') }}" alt="" class="absolute inset-0 -z-10 size-full object-cover object-[60%_62%] opacity-45">
            <h1 class="font-judul text-[clamp(28px,3.4vw,42px)] leading-tight font-bold text-balance">{{ $sapaan }}</h1>
            <p class="mt-1 text-isi font-semibold text-awan">{{ $hak }}</p>
        </header>

        @if ($sering)
            <nav aria-label="Paling sering dipakai" class="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
                @foreach ($sering as [$kelas, $judul, $ikon])
                    <a {{ generate_href_html($kelas::getUrl()) }} class="flex min-h-28 flex-col justify-between gap-3 rounded-[28px_12px_28px_12px] bg-surface p-5 text-isi font-bold hover:bg-persik">
                        <x-filament::icon :icon="$ikon" class="size-8 text-brand" />{{ $judul }}
                    </a>
                @endforeach
            </nav>
        @endif

        <div class="grid items-start gap-6 {{ $kas ? 'xl:grid-cols-[minmax(0,7fr)_minmax(0,3fr)]' : '' }}">
            <section aria-labelledby="judul-tugas" class="rounded-kartu bg-surface p-6 md:p-7">
                <h2 id="judul-tugas" class="font-judul text-[24px] leading-tight font-bold">Perlu kamu urus</h2>
                @if ($tugas === [])
                    <p class="mt-3 text-isi text-ink-muted">Tidak ada yang menunggu. Semua sudah beres.</p>
                @else
                    @include('filament.tugas', ['tugas' => array_slice($tugas, 0, 4)])
                    @if (count($tugas) > 4)
                        <details class="group border-t border-line">
                            <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 text-isi font-bold [&::-webkit-details-marker]:hidden">{{ count($tugas) - 4 }} lagi, tidak mendesak<x-ikon nama="lanjut" class="size-5 rotate-90 transition-transform group-open:-rotate-90 motion-reduce:transition-none" /></summary>
                            @include('filament.tugas', ['tugas' => array_slice($tugas, 4)])
                        </details>
                    @endif
                @endif
            </section>

            @if ($kas)
                <section aria-labelledby="judul-kas" class="rounded-kartu bg-brand p-6 text-surface md:p-7">
                    <h2 id="judul-kas" class="text-isi font-semibold text-awan">Dana kas sekarang</h2>
                    <p class="font-judul text-[clamp(34px,3.6vw,48px)] leading-tight font-bold">{{ $rupiah($kas['saldo']) }}</p>
                    @if ($kas['tunai'] > 0)<p class="mt-2 text-isi text-awan">{{ $rupiah($kas['tunai']) }} di antaranya tunai di tangan Sekben</p>@endif
                    <p class="mt-2 text-isi text-awan">{{ $kas['belum'] > 0 ? $rupiah($kas['belum']).' belum dibayar oleh '.$kas['orang'].' orang' : 'Semua tagihan sudah dibayar' }}</p>
                    <a {{ generate_href_html($kas['alamat']) }} class="mt-3 inline-flex min-h-12 items-center text-isi font-bold underline underline-offset-4">Buka laporan kas</a>
                </section>
            @endif

        </div>
    </div>
</x-filament-panels::page>
