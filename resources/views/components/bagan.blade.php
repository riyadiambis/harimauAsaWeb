@props(['jabatan', 'tingkat' => 0])

{{-- Komputer. Garis penghubungnya ada di .bagan, resources/css/app.css. --}}
<li>
    <div class="w-[230px] rounded-kartu px-5 py-4 text-center {{ ['bg-action text-malam', 'bg-nila text-surface'][$tingkat] ?? ($tingkat === 2 ? 'bg-persik text-malam' : 'bg-surface-alt') }}">
        <p class="text-label">{{ $jabatan->nama_jabatan }}</p>
        <p class="text-[19px] leading-snug font-bold {{ $jabatan->pemegang() ? '' : 'opacity-90' }}">{{ $jabatan->pemegang() ?? 'Belum diisi' }}</p>
    </div>
    @if ($jabatan->children->isNotEmpty())
        <ul>
            @foreach ($jabatan->children as $anak)
                <x-bagan :jabatan="$anak" :tingkat="$tingkat + 1" />
            @endforeach
        </ul>
    @endif
</li>
