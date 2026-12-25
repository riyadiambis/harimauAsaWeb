<x-layout.dasar judul="Periksa keanggotaan" class="bg-canvas">
    <main class="mx-auto flex min-h-screen w-full max-w-[460px] flex-col justify-center gap-4 px-5 py-10">
        @if ($member)
            @if ($member->berkartuWarga())
            <article class="overflow-hidden rounded-[48px_20px_48px_20px] bg-surface">
                <header class="flex items-center gap-4 px-7 py-6 {{ $disahkan ? 'bg-state-paid text-surface' : 'bg-state-due-latar text-state-due' }}">
                    <img src="{{ asset('gambar/logo.webp') }}" alt="Lambang Pertalian Silat Harimau Asa" width="80" height="70" class="h-auto w-20 flex-none">
                    <h1 class="font-judul text-[26px] leading-tight font-bold text-balance">{{ $disahkan ? 'Kartu berlaku, Warga sah' : 'Anggota aktif, belum disahkan' }}</h1>
                </header>

                <div class="px-7 pt-6 pb-3">
                    <p class="text-ink-muted">Kartu Tanda Warga</p>
                    <p class="font-judul text-[30px] leading-tight font-bold text-balance wrap-break-word">{{ $member->user->nama }}</p>
                    <dl class="mt-3">
                        @foreach (array_filter(['NIW' => $member->no_warga, 'Kedudukan' => $member->kedudukan(), 'Pengesahan' => $member->tanggal_naik_warga?->translatedFormat('j F Y'), 'Ranting' => $member->ranting?->nama]) as $nama => $isi)
                            <div class="flex justify-between gap-4 border-line py-3 not-last:border-b"><dt class="flex-none text-ink-muted">{{ $nama }}</dt><dd class="min-w-0 text-right font-bold">{{ $isi }}</dd></div>
                        @endforeach
                    </dl>
                </div>

                @if ($disahkan)
                    <p class="mx-7 mb-6 rounded-kontrol px-5 py-4 {{ match ($langsung) { true => 'bg-state-paid-latar text-state-paid', false => 'bg-state-late-latar text-state-late', null => 'bg-surface-alt' } }}">@if ($langsung)<strong>Dibuka langsung dari akunnya</strong>, baru saja.@elseif ($langsung === false)<strong>QR ini sudah lewat waktunya.</strong> Minta orangnya menunjukkan QR yang baru dari HP-nya.@else Ini QR dari gambar atau cetakan. Supaya yakin, minta orangnya membuka web lalu menekan <strong>Tunjukkan QR</strong>.@endif</p>
                    <section aria-labelledby="judul-paraf" class="bg-malam px-7 py-6 text-surface">
                        <h2 id="judul-paraf" class="text-awan">Diparaf secara digital oleh</h2>
                        <p class="font-judul text-[24px] leading-tight font-bold">{{ $member->disahkan_oleh }}</p>
                        <p>Guru Besar, {{ $member->disahkan_pada->translatedFormat('j F Y, H.i') }}</p>
                        <p class="mt-3 text-label text-awan">Kode paraf <span class="font-bold tracking-wide text-lampu tabular-nums">{{ App\Support\Pengesahan::kode($member) }}</span></p>
                    </section>
                @else
                    <p class="bg-surface-alt px-7 py-5">Guru Besar belum memaraf kartu ini. Tanyakan ke pengurus kalau perlu kepastian.</p>
                @endif
            </article>
            @else
                {{-- BR-65: sengaja tanpa lambang dan paraf, supaya tidak dikira Warga. --}}
                <article class="rounded-kartu bg-surface p-7">
                    <h1 class="font-judul text-[26px] leading-tight font-bold">Siswa aktif, belum Warga</h1>
                    <p class="mt-4 text-[21px] leading-snug font-bold wrap-break-word">{{ $member->user->nama }}</p>
                    <dl class="mt-2">
                        @foreach (array_filter(['Nomor siswa' => $member->nia, 'Sabuk' => App\Support\Sabuk::ke($member->tingkatan_urutan)['nama'], 'Ranting' => $member->ranting?->nama, 'Bergabung' => $member->tanggal_gabung?->translatedFormat('j F Y'), 'Diterima oleh' => implode(', ', array_filter([$member->diterima_oleh, $member->diterima_sebagai]))]) as $nama => $isi)
                            <div class="flex justify-between gap-4 border-line py-3 not-last:border-b"><dt class="flex-none text-ink-muted">{{ $nama }}</dt><dd class="min-w-0 text-right font-bold">{{ $isi }}</dd></div>
                        @endforeach
                    </dl>
                    <p class="mt-3 rounded-kontrol px-5 py-4 {{ $langsung ? 'bg-state-paid-latar text-state-paid' : 'bg-state-due-latar text-state-due' }}">@if ($langsung)<strong>Dibuka langsung dari akunnya</strong>, baru saja.@else<strong>QR ini sudah lewat waktunya.</strong> Datanya terbuka karena kamu pengurus.@endif</p>
                </article>
            @endif
            @if (session('status'))<p role="status" class="rounded-kontrol bg-state-paid-latar px-5 py-4 text-center font-semibold text-state-paid">{{ session('status') }}</p>@endif

            {{-- Hanya untuk yang sudah masuk dan memegang haknya. Orang luar tidak melihat bagian ini. --}}
            @if ($member->user_id !== auth()->id() && Gate::any(['kelolaKartu', 'catatHadir'], $member))
                <section aria-label="Untuk pengurus" class="flex flex-col gap-3 rounded-kartu bg-surface p-6">
                    @can('kelolaKartu', $member)
                        @if ($member->foto_kartu)
                            <div class="flex items-center gap-4"><img src="{{ route('kartu.foto', ['member' => $member, 'v' => substr(md5($member->foto_kartu), 0, 8)]) }}" alt="Foto {{ $member->user->nama }}" width="520" height="800" class="h-36 w-auto flex-none rounded-kontrol"><p>Cocokkan fotonya dengan orang di depanmu.</p></div>
                        @endif
                    @endcan
                    @can('catatHadir', $member)
                        @if ($hadir)
                            <p class="font-semibold">Sudah tercatat hadir latihan hari ini.</p>
                        @else
                            <form method="POST" action="{{ route('kartu.hadir', $member->kode_kartu) }}">
                                @csrf
                                @if (is_string(request('l')))<input type="hidden" name="l" value="{{ request('l') }}">@endif
                                <x-tombol class="w-full">Catat hadir hari ini</x-tombol>
                            </form>
                        @endif
                    @endcan
                </section>
            @endif
            <p class="text-center text-ink-muted">Diperiksa {{ now()->translatedFormat('j F Y, H.i') }}</p>
        @else
            <h1 class="rounded-kontrol bg-state-late-latar px-5 py-4 text-center font-judul text-[24px] font-bold text-state-late">QR tidak berlaku</h1>
            <p class="text-center">Kodenya sudah diganti, atau pemiliknya tidak aktif lagi. Minta orangnya membuka QR-nya langsung dari web.</p>
        @endif
        <x-tombol :href="route('beranda')" jenis="gelap">Buka web Harimau Asa</x-tombol>
    </main>
</x-layout.dasar>
