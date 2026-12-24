<ul class="max-h-80 overflow-y-auto rounded-kontrol bg-canvas px-4 py-1" tabindex="0" aria-label="Warga yang akan disahkan">
    @forelse ($warga as $m)
        <li class="border-line py-3 text-left not-last:border-b"><span class="block font-bold">{{ $m->user->nama }}</span><span class="block text-label text-ink-muted">{{ $m->no_warga }}, {{ $m->kedudukan() }}, {{ $m->tanggal_naik_warga->translatedFormat('j F Y') }}</span></li>
    @empty
        <li class="py-3">Tidak ada Warga yang siap disahkan dari pilihan ini.</li>
    @endforelse
</ul>
