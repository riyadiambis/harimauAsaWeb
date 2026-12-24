<x-filament-panels::page>
    <div class="flex flex-col gap-8">
        <p class="max-w-[46rem] text-isi">Ketiga jabatan ini sejajar. Kalau salah satunya mau diganti, dua yang lain harus setuju. Usulannya dibuat dari kotak jabatannya di Susunan pengurus.</p>

        <ul class="grid gap-4 md:grid-cols-3">
            @foreach ($pucuk as $p)
                <li class="rounded-kartu bg-surface p-6">
                    <span class="block text-label">{{ $p['nama'] }}</span>
                    <span class="block text-[21px] leading-snug font-bold">{{ $p['orang'] ?? 'Kosong' }}</span>
                    <span class="mt-2 block text-label font-semibold {{ $p['siap'] ? 'text-state-paid' : 'text-state-late' }}">{{ $p['keadaan'] }}</span>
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
