@php($warga = $member?->berkartuWarga() ?? false)

<x-layout.dasar judul="Periksa kartu" class="bg-canvas">
    <main class="mx-auto flex min-h-screen w-full max-w-[460px] flex-col justify-center gap-4 px-5 py-10">
        @if ($member)
            <article class="overflow-hidden rounded-[48px_20px_48px_20px] bg-surface">
                <header class="flex items-center gap-4 px-7 py-6 {{ $warga && ! $disahkan ? 'bg-state-due-latar text-state-due' : 'bg-state-paid text-surface' }}">
                    <img src="{{ asset('gambar/logo.webp') }}" alt="Lambang Pertalian Silat Harimau Asa" width="80" height="70" class="h-auto w-20 flex-none">
                    <h1 class="font-judul text-[26px] leading-tight font-bold text-balance">{{ match (true) { ! $warga => 'Kartu berlaku, siswa aktif', $disahkan => 'Kartu berlaku, Warga sah', default => 'Anggota aktif, belum disahkan' } }}</h1>
                </header>

                <div class="px-7 pt-6 pb-3">
                    <p class="text-ink-muted">{{ $warga ? 'Kartu Tanda Warga' : 'Kartu Siswa' }}</p>
                    <p class="font-judul text-[30px] leading-tight font-bold text-balance wrap-break-word">{{ $member->user->nama }}</p>
                    <dl class="mt-3">
                        @foreach (array_filter($warga
                            ? ['NIW' => $member->no_warga, 'Kedudukan' => $member->kedudukan(), 'Pengesahan' => $member->tanggal_naik_warga?->translatedFormat('j F Y'), 'Ranting' => $member->ranting?->nama]
                            : ['Nomor induk' => $member->nia, 'Sabuk' => $member->labelTingkatan(), 'Ranting' => $member->ranting?->nama]) as $nama => $isi)
                            <div class="flex justify-between gap-4 border-line py-3 not-last:border-b"><dt class="flex-none text-ink-muted">{{ $nama }}</dt><dd class="min-w-0 text-right font-bold">{{ $isi }}</dd></div>
                        @endforeach
                    </dl>
                </div>

                @if ($disahkan)
                    <section aria-labelledby="judul-paraf" class="bg-malam px-7 py-6 text-surface">
                        <h2 id="judul-paraf" class="text-awan">Diparaf secara digital oleh</h2>
                        <p class="font-judul text-[24px] leading-tight font-bold">{{ $member->disahkan_oleh }}</p>
                        <p>Guru Besar, {{ $member->disahkan_pada->translatedFormat('j F Y, H.i') }}</p>
                        <p class="mt-3 text-label text-awan">Kode paraf <span class="font-bold tracking-wide text-lampu tabular-nums">{{ App\Support\Pengesahan::kode($member) }}</span></p>
                    </section>
                @elseif ($warga)
                    <p class="bg-surface-alt px-7 py-5">Guru Besar belum memaraf kartu ini. Tanyakan ke pengurus kalau perlu kepastian.</p>
                @endif
            </article>
            <p class="text-center text-ink-muted">Diperiksa {{ now()->translatedFormat('j F Y, H.i') }}</p>
        @else
            <h1 class="rounded-kontrol bg-state-late-latar px-5 py-4 text-center font-judul text-[24px] font-bold text-state-late">Kartu tidak berlaku</h1>
            <p class="text-center">Kodenya sudah diganti, atau pemiliknya bukan anggota aktif lagi. Minta orangnya membuka kartunya langsung dari web.</p>
        @endif
        <x-tombol :href="route('beranda')" jenis="gelap">Buka web Harimau Asa</x-tombol>
    </main>
</x-layout.dasar>
