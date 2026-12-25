@php
    $rupiah = fn (int $n): string => 'Rp'.number_format($n, 0, ',', '.');
    $warga = $member?->berkartuWarga() ?? false;
@endphp

{{-- Kartunya yang utama. Sisanya hanya yang perlu dikerjakan dan kabar baru. --}}
<x-layout.portal judul="Beranda saya" aktif="rumah">
    <div class="flex items-center gap-3 px-5 pt-9 pb-5 text-surface md:mb-2 md:px-0 md:pt-0 md:text-ink">
        <h1 class="mr-auto min-w-0 font-judul text-judul-halaman text-balance">Halo, {{ strtok($user->nama, ' ') }}</h1>
        <x-tombol :href="route('beranda')" jenis="terang" class="min-h-12 flex-none gap-1 px-5 md:hidden">Lihat web</x-tombol>
    </div>

    <x-lembar class="grid items-start gap-5 lg:grid-cols-[minmax(0,6fr)_minmax(0,5fr)] lg:gap-7">
        @if (session('status'))
            <p role="status" class="rounded-kontrol bg-state-paid-latar px-5 py-4 font-semibold text-state-paid lg:col-span-full">{{ session('status') }}</p>
        @endif

        @if ($qr)
            <section aria-label="Kartumu" class="flex flex-col gap-3">
                <div data-kilau class="kilau"><x-kartu-silat :$member :$qr :foto="$member->foto_kartu ? route('kartu.foto', ['member' => $member, 'v' => substr(md5($member->foto_kartu), 0, 8)]) : null" /></div>
                @if (App\Support\Pengesahan::sah($member))<x-tunjukkan-qr :$member />@endif
                <a href="{{ route('kartu') }}" class="tekan flex min-h-14 items-center justify-between gap-2 rounded-kontrol bg-surface px-5 font-bold">{{ $member->foto_kartu ? 'Unduh kartu atau ganti foto' : 'Pasang foto di kartumu' }}<x-ikon nama="lanjut" class="size-5 flex-none" /></a>
            </section>
        @elseif ($member?->status === 'aktif' && ! $warga)
            {{-- BR-63: siswa tidak berkartu. Tanpa lambang dan foto, dan QR-nya hanya hidup sebentar, supaya tangkapan layarnya tidak dikira kartu. --}}
            @php($sabuk = App\Support\Sabuk::ke($member->tingkatan_urutan))
            <section aria-labelledby="judul-siswa" class="rounded-kartu bg-surface p-7">
                <h2 id="judul-siswa" class="font-judul text-[24px] font-bold">Siswa, belum Warga</h2>
                <div data-ikat aria-hidden="true" class="mt-4"><div><span class="block h-7 w-full rounded-[6px] border-2 border-malam {{ $sabuk['warna'] }}"></span></div></div>
                <dl class="mt-3">
                    @foreach (['Nomor siswa' => $member->nia ?? 'Belum terbit', 'Sabuk' => $sabuk['nama'], 'Ranting' => $member->ranting?->nama ?? 'Belum diisi', ...($member->diterima_oleh ? ['Diterima oleh' => implode(', ', array_filter([$member->diterima_oleh, $member->diterima_sebagai]))] : [])] as $nama => $isi)
                        <div class="flex justify-between gap-4 border-line py-3 not-last:border-b"><dt class="flex-none text-ink-muted">{{ $nama }}</dt><dd class="min-w-0 text-right font-bold tabular-nums">{{ $isi }}</dd></div>
                    @endforeach
                </dl>
                @if ($member->bisaDiperiksa())<div class="mt-3"><x-tunjukkan-qr :$member /></div>@endif
            </section>
        @else
            <p class="rounded-kartu bg-surface p-6">Datamu muncul di sini sesudah keanggotaanmu aktif.</p>
        @endif

        <div class="flex flex-col gap-5">
            {{-- Satu kartu untuk semua tagihan, supaya tidak menumpuk saat ada beberapa. --}}
            @if ($belum->isNotEmpty())
                <section aria-labelledby="judul-belum" class="rounded-kartu bg-persik px-6 pt-5 pb-2 text-malam">
                    <h2 id="judul-belum" class="font-semibold">Belum dibayar</h2>
                    @foreach ($belum as $t)
                        <div class="flex items-center justify-between gap-4 border-malam/20 py-4 not-last:border-b">
                            <div class="min-w-0">
                                <h3 class="text-judul-kartu text-balance">{{ $t->kumpulan_id ? $t->labelUntuk() : 'Kas '.$t->labelUntuk() }}</h3>
                                @php($batas = $t->period?->tanggal_tutup ?? $t->kumpulan?->tanggal_tutup)
                                <p>{{ $rupiah($t->nominal_tagihan) }}{{ $t->totalDenda() > 0 ? ', termasuk denda' : '' }}</p>
                                @if ($batas)<p>{{ $batas->endOfDay()->isFuture() ? 'Paling lambat' : 'Lewat batas' }} {{ $batas->translatedFormat('j F Y') }}</p>@endif
                            </div>
                            <x-tombol :href="route('kas.bayar', $t)" class="flex-none px-5!" aria-label="Bayar {{ $t->labelUntuk() }}">Bayar</x-tombol>
                        </div>
                    @endforeach
                </section>
            @endif

            @foreach ($diperiksa as $t)
                <a href="{{ route('kas.bayar', $t) }}" class="flex min-h-14 items-center justify-between gap-3 rounded-kartu bg-state-wait-latar px-6 py-4 font-semibold text-state-wait">Bukti {{ $t->labelUntuk() }} sedang diperiksa<x-ikon nama="lanjut" /></a>
            @endforeach

            <section aria-labelledby="judul-pengumuman" class="rounded-[48px_20px_20px_20px] bg-surface-alt p-7">
                <h2 id="judul-pengumuman" class="font-judul text-[24px] font-bold">Pengumuman</h2>
                @if ($pengumuman->isEmpty())
                    <p class="mt-2 text-ink-muted">Belum ada pengumuman baru.</p>
                @else
                    <ul class="mt-2">
                        @foreach ($pengumuman as $post)
                            <li class="border-line-kontrol/50 not-last:border-b">
                                <a href="{{ route('kabar-anggota.baca', $post->slug) }}" class="block py-3">
                                    <span class="block font-bold">{{ $post->judul }}</span>
                                    <span class="block text-label text-ink-muted">{{ $post->penting ? 'Penting, ' : '' }}{{ $post->published_at->translatedFormat('j F Y') }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Hanya yang tidak ada di menunya. --}}
            <nav aria-label="Pintasan" class="grid gap-3 sm:grid-cols-2 {{ $warga ? 'md:grid-cols-1' : '' }}">
                <a href="{{ route('latihan') }}" class="tekan flex min-h-18 items-center gap-4 rounded-[40px_16px_40px_16px] bg-brand px-6 py-4 font-bold text-surface"><x-ikon nama="latihan" />Latihan saya</a>
                @if (auth()->user()->wajibIuran())
                    <a href="{{ route('kumpulan') }}" class="tekan flex min-h-18 items-center gap-4 rounded-[16px_40px_16px_40px] bg-senja px-6 py-4 font-bold text-malam md:hidden"><x-ikon nama="kumpulan" />Kumpulan dana</a>
                @endif
                @unless ($warga)
                    <a href="{{ route('menjadi-warga') }}" class="tekan flex min-h-18 items-center gap-4 rounded-[16px_40px_16px_40px] bg-senja px-6 py-4 font-bold text-malam"><x-ikon nama="saya" />Cara menjadi Warga</a>
                @endunless
            </nav>

            <div x-data>
                <button type="button" x-on:click="$refs.tanya.showModal()" class="tekan flex min-h-14 w-full cursor-pointer items-center justify-between rounded-kontrol bg-surface px-5 font-bold">Keluar<x-ikon nama="keluar" /></button>

                <dialog x-ref="tanya" x-on:click.self="$el.close()" aria-labelledby="judul-keluar" class="tanya m-auto w-[min(92vw,400px)] rounded-kartu bg-surface p-7 text-ink backdrop:bg-malam/70">
                    <h2 id="judul-keluar" class="font-judul text-[26px] leading-tight font-bold">Keluar dari akunmu?</h2>
                    <p class="mt-2">Untuk masuk lagi kamu perlu username dan kata sandi.</p>
                    <div class="mt-6 grid grid-cols-2 gap-3">
                        <x-tombol type="button" jenis="malam" x-on:click="$refs.tanya.close()" autofocus>Batal</x-tombol>
                        <form method="POST" action="{{ route('keluar') }}">
                            @csrf
                            <x-tombol class="w-full">Ya, keluar</x-tombol>
                        </form>
                    </div>
                </dialog>
            </div>
        </div>
    </x-lembar>
</x-layout.portal>
