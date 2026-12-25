<x-filament-panels::page>
    @if ($daftarRanting === [])
        <p class="rounded-kartu bg-surface p-6 text-isi">Kamu belum terikat ranting mana pun. Minta pengurus mengisi rantingmu.</p>
    @else
        <div class="flex flex-col gap-6">
            <div class="grid gap-4 sm:grid-cols-2 lg:max-w-[40rem]">
                <label class="flex flex-col gap-2 font-bold">Ranting
                    <select wire:model.live="ranting" class="min-h-13 w-full rounded-kontrol border border-line-kontrol bg-surface px-4 font-semibold">
                        @foreach ($daftarRanting as $id => $nama)<option value="{{ $id }}">{{ $nama }}</option>@endforeach
                    </select>
                </label>
                <label class="flex flex-col gap-2 font-bold">Bulan
                    <select wire:model.live="bulan" class="min-h-13 w-full rounded-kontrol border border-line-kontrol bg-surface px-4 font-semibold">
                        @foreach ($pilihanBulan as $nilai => $nama)<option value="{{ $nilai }}">{{ $nama }}</option>@endforeach
                    </select>
                </label>
            </div>

            <section aria-labelledby="judul-rekap" class="rounded-kartu bg-surface p-6 lg:p-8">
                <h2 id="judul-rekap" class="font-judul text-[26px] leading-tight font-bold">{{ $latihan->isEmpty() ? 'Belum ada latihan tercatat bulan ini' : $latihan->count().' kali latihan' }}</h2>
                @if ($latihan->isNotEmpty())
                    <p class="mt-1 text-isi">Tanggal {{ $latihan->map(fn ($l) => $l->tanggal->day)->join(', ', ' dan ') }}</p>
                    <ul class="mt-4">
                        @foreach ($orang as $o)
                            <li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-5 gap-y-2 border-line py-4 not-last:border-b md:grid-cols-[minmax(0,2fr)_minmax(0,3fr)_9rem]">
                                <span class="min-w-0"><span class="block font-bold">{{ $o['nama'] }}</span>@if ($o['tamu'])<span class="block text-label text-ink-muted">Tamu dari ranting lain</span>@endif @if ($o['asal'])<span class="block text-label text-ink-muted">{{ $o['asal'] }}</span>@endif</span>
                                <span class="text-right font-bold tabular-nums md:order-last">{{ $o['hadir'] }} dari {{ $o['jumlah'] }}@if ($o['izin'])<span class="block text-label font-medium text-ink-muted">{{ $o['izin'] }} izin</span>@endif</span>
                                <span aria-hidden="true" class="col-span-full h-3 overflow-hidden rounded-full bg-surface-alt md:col-span-1"><span class="block h-full rounded-full bg-action" style="width: {{ $o['persen'] ?? 0 }}%"></span></span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    @endif
</x-filament-panels::page>
