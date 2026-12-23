@php
    use App\Support\UraianAudit;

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

        <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,7fr)_minmax(0,3fr)]">
            <div class="flex flex-col gap-8">
            <section aria-labelledby="judul-tugas" class="rounded-kartu bg-surface p-6 md:p-7">
                <h2 id="judul-tugas" class="font-judul text-[24px] leading-tight font-bold">Perlu kamu urus</h2>
                @if ($tugas === [])
                    <p class="mt-3 text-isi text-ink-muted">Tidak ada yang menunggu. Semua sudah beres.</p>
                @else
                    <ul class="mt-2">
                        @foreach ($tugas as $t)
                            <li class="flex items-center gap-4 border-line py-3.5 not-last:border-b">
                                <p class="min-w-0 flex-1 text-isi">@if ($t['jumlah'])<strong class="font-judul text-[24px] leading-none font-bold">{{ $t['jumlah'] }}</strong> @endif{{ $t['judul'] }}</p>
                                <a {{ generate_href_html($t['alamat']) }} class="tombol-tugas" aria-label="{{ $t['tombol'] }}, {{ $t['judul'] }}">{{ $t['tombol'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

        @if ($kelompok->isNotEmpty())
            <section aria-labelledby="judul-ubah">
                <h2 id="judul-ubah" class="mb-4 font-judul text-[28px] leading-tight font-bold">Yang bisa kamu ubah</h2>
                <div class="gap-6 md:columns-2">
                    @foreach ($kelompok as $nama => $menu)
                        <section class="mb-6 break-inside-avoid overflow-hidden rounded-kartu bg-surface">
                            <h3 class="bg-surface-alt px-6 py-3.5 text-isi font-bold">{{ $nama }}</h3>
                            <ul class="px-3 py-2">
                                @foreach ($menu as [$kelas, $judul, $keterangan])
                                    <li>
                                        <a {{ generate_href_html($kelas::getUrl()) }} class="flex min-h-16 items-center gap-4 rounded-kontrol px-3 py-2.5 hover:bg-canvas">
                                            <x-filament::icon :icon="$kelas::getNavigationIcon()" class="size-7 flex-none text-brand" />
                                            <span class="min-w-0 flex-1"><span class="block text-isi leading-snug font-bold">{{ $judul }}</span><span class="block text-label leading-snug text-ink-muted">{{ $keterangan }}</span></span>
                                            <x-ikon nama="lanjut" class="size-5 text-ink-muted" />
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            </section>
        @endif
            </div>

            <div class="flex flex-col gap-6">
                @if ($kas)
                    <section aria-labelledby="judul-kas" class="rounded-kartu bg-brand p-6 text-surface md:p-7">
                        <h2 id="judul-kas" class="text-isi font-semibold text-awan">Dana kas sekarang</h2>
                        <p class="font-judul text-[clamp(34px,3.6vw,48px)] leading-tight font-bold">{{ $rupiah($kas['saldo']) }}</p>
                        @if ($kas['tunai'] > 0)<p class="mt-2 text-isi text-awan">{{ $rupiah($kas['tunai']) }} di antaranya tunai di tangan Sekben</p>@endif
                        <p class="mt-2 text-isi text-awan">{{ $kas['belum'] > 0 ? $rupiah($kas['belum']).' belum dibayar oleh '.$kas['orang'].' orang' : 'Semua tagihan sudah dibayar' }}</p>
                        <a {{ generate_href_html($kas['alamat']) }} class="mt-3 inline-flex min-h-12 items-center text-isi font-bold underline underline-offset-4">Buka laporan kas</a>
                    </section>
                @endif

                @if ($perubahan !== null)
                    <section aria-labelledby="judul-perubahan" class="rounded-kartu bg-surface p-6 md:p-7">
                        <h2 id="judul-perubahan" class="font-judul text-[24px] leading-tight font-bold">Perubahan terakhir</h2>
                        @if ($perubahan->isEmpty())
                            <p class="mt-3 text-isi text-ink-muted">Belum ada perubahan.</p>
                        @else
                            <ul class="mt-2">
                                @foreach ($perubahan as $p)
                                    <li class="border-line py-3 text-label not-last:border-b">
                                        <p class="font-bold">{{ UraianAudit::subjek($p) }}</p>
                                        <p class="text-ink-muted">{{ $p->actor?->nama ?? 'Sistem' }}, {{ $p->created_at->diffForHumans() }}</p>
                                    </li>
                                @endforeach
                            </ul>
                            <a {{ generate_href_html($alamatRiwayat) }} class="mt-2 inline-flex min-h-12 items-center text-isi font-bold underline underline-offset-4">Lihat semua</a>
                        @endif
                    </section>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
