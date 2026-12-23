<x-layout.portal judul="Perangkat yang masuk" aktif="saya">
    <x-kepala-portal judul="Perangkat yang masuk" pengantar="Akunmu sedang terbuka di sini." :kembali="route('profil-saya')" />

    <x-lembar class="grid items-start gap-5 md:grid-cols-2">
        @if (session('status'))
            <p role="status" class="rounded-kontrol bg-state-paid-latar px-5 py-4 font-semibold text-state-paid md:col-span-2">{{ session('status') }}</p>
        @endif

        <ul class="rounded-kartu bg-surface px-6 py-3">
            @foreach ($perangkat as $p)
                <li class="flex items-center justify-between gap-4 border-line py-4 not-last:border-b">
                    <span><span class="block font-bold">{{ $p['nama'] }}</span><span class="block text-label text-ink-muted">{{ $p['ini'] ? 'Sedang kamu pakai' : 'Terakhir dipakai '.$p['terakhir']->diffForHumans() }}</span></span>
                    @if ($p['ini'])
                        <span class="flex-none rounded-full bg-state-paid-latar px-4 py-1.5 text-label font-bold text-state-paid">Perangkat ini</span>
                    @endif
                </li>
            @endforeach
        </ul>

        <section aria-labelledby="judul-keluarkan" class="rounded-kartu bg-surface-alt p-6">
            <h2 id="judul-keluarkan" class="font-judul text-[24px] font-bold">Ada yang tidak kamu kenal?</h2>
            <p class="mt-2">Keluarkan semua perangkat lain, termasuk yang memilih "Ingat saya". Sesudah itu, <x-tautan :href="route('ganti-sandi.edit')">ganti kata sandimu</x-tautan>.</p>
            <form method="POST" action="{{ route('perangkat.keluarkan') }}" class="mt-5 flex flex-col gap-5">
                @csrf
                @method('DELETE')
                <x-kolom nama="sandi" label="Kata sandimu" tipe="password" autocomplete="current-password" />
                <x-tombol jenis="gelap">Keluarkan perangkat lain</x-tombol>
            </form>
        </section>
    </x-lembar>
</x-layout.portal>
