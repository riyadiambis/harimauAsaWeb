@php($warna = ['hadir' => 'bg-state-paid-latar text-state-paid', 'izin' => 'bg-state-wait-latar text-state-wait', 'tidak' => 'bg-state-late-latar text-state-late'])

<x-layout.portal judul="Latihan saya" aktif="saya">
    <x-kepala-portal judul="Latihan saya" pengantar="Catatan hadir enam bulan terakhir, diisi pelatih." :kembali="route('profil-saya')" />

    <x-lembar class="flex flex-col gap-5">
        @if (session('status'))<p role="status" class="rounded-kontrol bg-state-paid-latar px-5 py-4 font-semibold text-state-paid">{{ session('status') }}</p>@endif
        @if ($galat = session('galat') ?? $errors->first('keberatan'))<p role="alert" class="rounded-kontrol bg-state-late-latar px-5 py-4 font-semibold text-state-late">{{ $galat }}</p>@endif

        {{-- Ringkasannya berdampingan di atas, bulannya mengisi dua kolom. --}}
        <div class="grid gap-5 {{ $jumlah > 0 ? 'md:grid-cols-2' : '' }}">
            @if ($jumlah > 0)
                <section aria-labelledby="judul-hitung" class="rounded-kartu bg-persik p-6 text-malam">
                    <h2 id="judul-hitung" class="font-judul text-[26px] leading-tight font-bold">Hadir {{ $hitung->get('hadir', 0) }} dari {{ $jumlah }} latihan</h2>
                    <div aria-hidden="true" class="mt-4 flex h-4 overflow-hidden rounded-full bg-surface">
                        <span class="bg-state-paid" style="width: {{ round($hitung->get('hadir', 0) / $jumlah * 100, 1) }}%"></span>
                        <span class="bg-state-wait" style="width: {{ round($hitung->get('izin', 0) / $jumlah * 100, 1) }}%"></span>
                    </div>
                    <p class="mt-3 font-semibold">Izin {{ $hitung->get('izin', 0) }} kali, tidak hadir {{ $hitung->get('tidak', 0) }} kali</p>
                </section>
            @endif

            <section aria-labelledby="judul-jadwal" class="rounded-kartu bg-surface-alt p-6">
                <h2 id="judul-jadwal" class="font-judul text-[24px] font-bold">Jadwal {{ $member?->ranting ? 'ranting '.$member->ranting->nama : 'latihan' }}</h2>
                <p class="mt-2">{{ $member?->ranting?->jadwal_latihan ?? 'Jadwalnya belum diisi pengurus.' }}</p>
                @if ($member?->ranting?->tempat_latihan)<p class="text-ink-muted">{{ $member->ranting->tempat_latihan }}</p>@endif
            </section>
        </div>

        @if ($terlewat->isNotEmpty())
            <section aria-labelledby="judul-terlewat" class="rounded-kartu bg-surface-alt p-6">
                <h2 id="judul-terlewat" class="font-judul text-[24px] font-bold">Latihan yang belum menandaimu</h2>
                <ul class="mt-2">
                    @foreach ($terlewat as $l)
                        <li class="border-line-kontrol/50 py-2 not-last:border-b"><span class="font-semibold">{{ $l->tanggal->translatedFormat('l, j F') }}</span><x-bantah-hadir :latihan="$l" tombol="Aku hadir" /></li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section aria-labelledby="judul-catatan" class="rounded-kartu bg-surface p-6">
            <h2 id="judul-catatan" class="font-judul text-[24px] font-bold">Catatan hadir</h2>
            <div class="gap-10 lg:columns-2">
            @forelse ($perBulan as $bulan => $baris)
                <h3 class="break-after-avoid pt-5 font-bold">{{ $bulan }}</h3>
                <ul>
                    @foreach ($baris as $k)
                        <li class="break-inside-avoid border-line py-3 not-last:border-b">
                            <div class="flex items-center justify-between gap-4">
                            <span class="min-w-0"><span class="block font-semibold">{{ $k->latihan->tanggal->translatedFormat('l, j F') }}</span><span class="block text-label text-ink-muted">{{ $k->latihan->catatan ?? $k->latihan->ranting?->nama }}</span>@if ($asal = $k->asal())<span class="block text-label text-ink-muted">{{ $asal }}</span>@endif</span>
                            <span class="flex-none rounded-full px-4 py-1.5 text-label font-bold {{ $warna[$k->status] }}">{{ App\Models\Kehadiran::LABEL[$k->status] }}</span>
                            </div>
                            @if ($k->keberatan)
                                <p class="mt-2 rounded-kontrol px-4 py-3 text-label {{ $k->dibantah() ? 'bg-state-wait-latar text-state-wait' : 'bg-surface-alt' }}"><strong>{{ $k->dibantah() ? 'Menunggu pelatih:' : 'Sudah diperiksa pelatih:' }}</strong> {{ $k->keberatan }}</p>
                            @elseif (! $k->latihan->terkunci())
                                <x-bantah-hadir :latihan="$k->latihan" />
                            @endif
                        </li>
                    @endforeach
                </ul>
            @empty
                <p class="mt-2 text-ink-muted">Belum ada catatan. Muncul di sini begitu pelatih mengisi absensi.</p>
            @endforelse
            </div>
        </section>
    </x-lembar>
</x-layout.portal>
