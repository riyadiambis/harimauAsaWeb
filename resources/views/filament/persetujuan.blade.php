<x-filament-panels::page>
    <div class="flex flex-col gap-8">
        <p class="max-w-[46rem] text-isi">Tiga jabatan ini diangkat, sejajar, dan memegang semua hak. Nama dan haknya tetap, yang berganti hanya orangnya.</p>

        <ul class="grid gap-4 md:grid-cols-3">
            @foreach ($pucuk as $kunci => $p)
                <li class="flex flex-col rounded-kartu bg-surface p-6">
                    <span class="text-label">{{ $p['nama'] }}</span>
                    <span class="text-[21px] leading-snug font-bold">{{ $p['kotak']?->pemegang() ?? 'Kosong' }}</span>
                    @if ($p['kotak']?->diangkat_pada)<span class="text-label text-ink-muted">Diangkat {{ $p['kotak']->diangkat_pada->translatedFormat('j F Y') }}</span>@endif
                    <span class="mt-2 mb-5 text-label font-semibold {{ $p['halangan'] === null ? 'text-state-paid' : 'text-state-late' }}">{{ $p['halangan'] ?? 'Bisa memberi suara' }}</span>
                    @if ($p['kotak'])<span class="mt-auto">{{ ($this->usulkanAction)(['pucuk' => $kunci]) }}</span>@endif
                </li>
            @endforeach
        </ul>

        <section aria-labelledby="judul-menunggu">
            <h2 id="judul-menunggu" class="mb-4 font-judul text-[28px] leading-tight font-bold">Menunggu persetujuan</h2>
            @forelse ($menunggu as ['usulan' => $u, 'penyetuju' => $penyetuju])
                <article wire:key="usulan-{{ $u->id }}" class="mb-4 grid gap-6 rounded-kartu bg-surface p-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] lg:p-8">
                    <div>
                        <p class="text-label">{{ $u->jabatan->nama_jabatan }}</p>
                        <h3 class="text-[24px] leading-snug font-bold">{{ $u->calon->nama }}</h3>
                        <p class="mt-1 text-isi">menggantikan {{ $u->jabatan->pemegang() ?? 'yang masih kosong' }}{{ $u->serah_terima ? ', dengan serah terima '.App\Support\Pucuk::HARI_SERAH.' hari' : '' }}.</p>
                        <p class="mt-3 text-label text-ink-muted">Diusulkan {{ $u->pengusul->nama }}. Berlaku sampai {{ $u->berlaku_sampai->translatedFormat('j F Y') }}.</p>
                    </div>
                    <div class="flex flex-col gap-4">
                        <ul>
                            @foreach ($penyetuju as $orang)
                                @php($sudah = in_array($orang->id, $u->suara ?? [], true))
                                <li class="flex min-h-12 items-center justify-between gap-4 border-line py-2 not-last:border-b">
                                    <span class="font-semibold">{{ $orang->nama }}</span>
                                    @if ($sudah)<span class="font-semibold text-state-paid">Setuju</span>
                                    @elseif (! $orang->is(auth()->user()) && ($wa = $this::tautanKabari($orang->no_hp, $u)))<a href="{{ $wa }}" target="_blank" rel="noopener" class="tombol-tugas">Kabari lewat WhatsApp</a>
                                    @else<span class="text-ink-muted">Belum</span>@endif
                                </li>
                            @endforeach
                        </ul>
                        @if ($penyetuju->count() < App\Support\Pucuk::SUARA_MINIMAL)<p class="font-semibold text-state-late">Belum bisa disahkan, karena yang bisa memberi suara baru {{ $penyetuju->count() }} orang.</p>@endif
                        <div class="flex flex-wrap gap-3">
                            @if ($penyetuju->contains('id', auth()->id()) && ! in_array(auth()->id(), $u->suara ?? [], true))
                                {{ ($this->setujuiAction)(['id' => $u->id]) }}
                                {{ ($this->tolakAction)(['id' => $u->id]) }}
                            @endif
                            @if ($u->diusulkan_oleh === auth()->id()){{ ($this->batalkanAction)(['id' => $u->id]) }}@endif
                        </div>
                    </div>
                </article>
            @empty
                <p class="rounded-kartu bg-surface p-6 text-isi">Tidak ada usulan yang menunggu.</p>
            @endforelse
        </section>

        <section aria-labelledby="judul-aturan" class="rounded-kartu bg-surface-alt p-6 lg:p-8">
            <h2 id="judul-aturan" class="font-judul text-[24px] leading-tight font-bold">Aturan suara</h2>
            <ul class="mt-3 grid list-disc gap-x-10 gap-y-2 pl-5 lg:grid-cols-2">
                <li>Mengganti satu orang perlu persetujuan dua jabatan pusat lainnya.</li>
                <li>Kalau salah satunya belum bisa bersuara, pemegang yang sekarang ikut ditanya.</li>
                <li>Selalu butuh dua suara dari dua orang. Satu orang tidak pernah cukup.</li>
                <li>Satu penolakan menghentikan usulannya, dan alasannya tercatat.</li>
                <li>Usulan berlaku {{ App\Support\Pucuk::HARI_USULAN }} hari.</li>
                <li>Sandi yang direset orang lain membekukan suaranya {{ App\Support\Pucuk::HARI_BEKU }} hari.</li>
            </ul>
        </section>

        @if ($selesai->isNotEmpty())
            <section aria-labelledby="judul-selesai">
                <h2 id="judul-selesai" class="mb-4 font-judul text-[28px] leading-tight font-bold">Yang sudah selesai</h2>
                <ul class="rounded-kartu bg-surface px-6 py-2">
                    @foreach ($selesai as $u)
                        <li class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1 border-line py-4 not-last:border-b">
                            <span class="min-w-0"><span class="font-bold">{{ $u->calon->nama }}</span> untuk {{ $u->jabatan->nama_jabatan }}@if ($u->alasan)<span class="block text-label text-ink-muted">{{ $u->alasan }}</span>@endif</span>
                            <span class="text-label">{{ App\Models\UsulanJabatan::LABEL_STATUS[$u->keadaan()] }}, {{ ($u->selesai_pada ?? $u->berlaku_sampai)->translatedFormat('j F Y') }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-filament-panels::page>
