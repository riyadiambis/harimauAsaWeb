@props(['jabatan', 'tingkat' => 0])

{{-- HP: daftar menjorok yang bisa dibuka dan ditutup, bukan pohon bergaris. --}}
@php($kartu = 'flex min-h-18 items-center gap-3 rounded-kontrol px-5 py-3 '.($jabatan->pendamping ? 'border-2 border-malam bg-surface' : ['bg-action text-malam', 'bg-nila text-surface'][$tingkat] ?? ($tingkat === 2 ? 'bg-persik text-malam' : 'bg-surface-alt')))

<li>
    @if ($jabatan->children->isNotEmpty())
        <details open class="group">
            <summary class="cursor-pointer list-none [&::-webkit-details-marker]:hidden {{ $kartu }}">
                <span class="min-w-0 flex-1"><span class="block text-label">{{ $jabatan->nama_jabatan }}</span><span class="block font-bold">{{ $jabatan->pemegang() ?? 'Belum diisi' }}</span></span>
                <x-ikon nama="lanjut" class="size-6 transition-transform group-open:rotate-90 motion-reduce:transition-none" />
            </summary>
            <ul class="mt-2 ml-3 flex flex-col gap-2 border-l-2 border-line-kontrol pl-3">
                @foreach ($jabatan->children as $anak)
                    <x-bagan-hp :jabatan="$anak" :tingkat="$tingkat + 1" />
                @endforeach
            </ul>
        </details>
    @else
        <div class="{{ $kartu }}"><span><span class="block text-label">{{ $jabatan->nama_jabatan }}</span><span class="block font-bold">{{ $jabatan->pemegang() ?? 'Belum diisi' }}</span></span></div>
    @endif
</li>
