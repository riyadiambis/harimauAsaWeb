@php
    use App\Models\Setting;

    $rupiah = fn (int $n): string => 'Rp'.number_format($n, 0, ',', '.');
    $kumpulan = $tagihan->kumpulan_id !== null;
    $untuk = $kumpulan ? $tagihan->labelUntuk() : 'kas '.$tagihan->labelUntuk();
    $namaKembali = $kumpulan ? 'Lihat kumpulan' : 'Lihat rumah kas';
@endphp

<x-layout.portal :judul="'Bayar '.$untuk" :aktif="$kumpulan ? 'kumpulan' : 'kas'" fokus>
    <div class="flex items-center gap-3 px-5 pt-8 text-surface md:mb-6 md:px-0 md:pt-0 md:text-ink">
        <a href="{{ $kembali }}" aria-label="Kembali" class="grid size-12 flex-none place-items-center rounded-kontrol bg-panel text-surface hover:bg-panel-aktif"><x-ikon nama="kembali" /></a>
        <h1 class="font-judul text-[clamp(24px,3.4vw,40px)] leading-[1.16] font-bold">Bayar {{ $untuk }}</h1>
    </div>

    <div class="px-4 pt-5 pb-14 md:p-0">
        @if (session('galat'))
            <p role="alert" class="mb-5 rounded-kontrol bg-state-late-latar px-5 py-4 font-semibold text-state-late">{{ session('galat') }}</p>
        @endif

        @if ($keadaan === 'qris')
            <div class="mx-auto grid max-w-[1040px] gap-5 lg:grid-cols-[2fr_3fr]" x-data="tungguQris(@js(route('kas.qris.status', $qris)), {{ $qris->habis_at->getTimestampMs() }})">
                <section aria-label="Kode QRIS" class="flex flex-col items-center gap-4 rounded-kartu bg-surface p-6 text-center">
                    <img src="{{ route('kas.qris.gambar', $qris) }}" alt="Kode QRIS senilai {{ $rupiah($qris->nominal) }}" width="300" height="300" class="aspect-square w-full max-w-[300px] rounded-kontrol">
                    <a href="{{ route('kas.qris.gambar', $qris) }}" download="qris-harimau-asa.png" class="tekan inline-flex min-h-12 items-center rounded-full bg-surface-alt px-6 font-bold">Simpan gambar QRIS</a>
                </section>

                <section aria-label="Jumlah dan cara bayar" class="rounded-[36px] bg-nila p-6 text-surface md:p-8">
                    <p>Bayar dengan QRIS</p>
                    <p class="font-judul text-[clamp(52px,7vw,84px)] leading-[1.16] font-bold">{{ $rupiah($qris->nominal) }}</p>
                    <p class="mt-1 text-awan">Jumlahnya sudah terisi di kode, jadi tidak perlu mengetik apa pun.</p>

                    <div class="mt-5 h-2 overflow-hidden rounded-full bg-panel-aktif" aria-hidden="true"><div class="ombak h-full rounded-full bg-lampu" :style="`width:${persen}%`"></div></div>
                    <p class="mt-2 text-label text-awan">Berlaku sampai pukul {{ $qris->habis_at->format('H.i') }}<span x-cloak x-show="sisa > 0">, <span x-text="teks"></span> lagi</span></p>

                    <ol class="mt-6 list-decimal space-y-2 pl-6 marker:font-bold marker:text-lampu">
                        <li>Pindai kodenya dari aplikasi bank atau dompet digital apa saja.</li>
                        <li>Membayar dari HP ini? Simpan gambarnya, lalu buka dari galeri di aplikasi bankmu.</li>
                        <li>Halaman ini berubah sendiri begitu uangnya masuk. Tidak perlu kirim bukti.</li>
                    </ol>

                    <p role="status" class="mt-6 flex items-center gap-3 rounded-kontrol bg-panel px-5 py-4 font-semibold">
                        <span class="denyut size-3 flex-none rounded-full bg-lampu" aria-hidden="true"></span>
                        <span x-text="kabar">Menunggu pembayaranmu</span>
                    </p>
                </section>

                @if ($qris->uji)
                    <section class="rounded-kartu bg-state-due-latar p-6 text-state-due lg:col-span-2">
                        <h2 class="font-bold">Mode uji, jangan dibayar sungguhan</h2>
                        <p class="mt-1">Salin alamat gambar ini ke <a href="https://simulator.sandbox.midtrans.com/v2/qris/index" target="_blank" rel="noopener" class="font-bold underline underline-offset-4">simulator Midtrans</a> untuk pura-pura membayar.</p>
                        <p class="mt-2 break-all">{{ $qris->url_uji }}</p>
                    </section>
                @endif
            </div>
        @elseif ($keadaan === 'transfer')
            @php
                $angka = $rupiah($tagihan->nominal_bayar);
                $lama = (int) Setting::nilai('kode_berlaku_jam') * 3600 * 1000;
            @endphp

            <div class="grid gap-5 lg:grid-cols-[3fr_2fr]">
                <section aria-label="Jumlah transfer" class="rounded-[36px] bg-nila p-6 text-surface md:p-8" x-data="sisaKode({{ $tagihan->kode_expired_at->getTimestampMs() }}, {{ $lama }})">
                    <p>Transfer tepat sejumlah</p>
                    <p class="font-judul text-[clamp(56px,8vw,92px)] leading-[1.16] font-bold">{{ mb_substr($angka, 0, -2) }}<span data-kode class="inline-block text-lampu">{{ mb_substr($angka, -2) }}</span></p>
                    <p class="mt-1 text-awan">Dua angka terakhir adalah kodemu. Jangan dibulatkan, supaya uangmu gampang dikenali.</p>

                    <div class="mt-5 h-2 overflow-hidden rounded-full bg-panel-aktif" aria-hidden="true"><div class="ombak h-full rounded-full bg-lampu" :style="`width:${persen}%`"></div></div>
                    <p class="mt-2 text-label text-awan">Berlaku sampai pukul {{ $tagihan->kode_expired_at->format('H.i') }}<span x-cloak x-show="sisa > 0">, <span x-text="teks"></span> lagi</span></p>

                    @if (Setting::nilai('nomor_kantong'))
                        <div class="mt-6 flex items-center justify-between gap-3 rounded-3xl bg-brand py-4 pr-4 pl-5" x-data="salin(@js(preg_replace('/\D/', '', Setting::nilai('nomor_kantong'))))">
                            <div class="min-w-0">
                                <p class="text-label text-awan">{{ Setting::nilai('nama_kantong') ?? 'Nomor kantong' }}</p>
                                <p x-ref="isi" class="text-[20px] font-bold break-words">{{ Setting::nilai('nomor_kantong') }}</p>
                            </div>
                            <x-tombol type="button" jenis="terang" class="min-h-12 px-5" @click="salin"><span aria-live="polite" x-text="sudah ? 'Tersalin' : 'Salin'">Salin</span></x-tombol>
                        </div>
                    @endif
                </section>

                @if (Setting::nilai('qris_path'))
                    <section aria-label="QRIS" class="flex flex-col items-center gap-3 rounded-kartu bg-surface p-6 text-center">
                        <img src="{{ route('kas.qris') }}" alt="Kode QRIS perguruan" class="w-full max-w-[280px] rounded-kontrol">
                        <p>Pindai dari aplikasi bank atau dompet digital, lalu ketik jumlahnya sampai angka terakhir.</p>
                        <a href="{{ route('kas.qris') }}" download class="tekan inline-flex min-h-12 items-center rounded-full bg-surface-alt px-6 font-bold">Simpan QRIS</a>
                    </section>
                @endif

                <section aria-labelledby="judul-unggah" class="rounded-kartu bg-surface p-6 lg:col-span-2 lg:grid lg:grid-cols-2 lg:gap-10">
                    <div class="mb-4">
                        <h2 id="judul-unggah" class="font-judul text-[26px] leading-tight font-bold">Sudah transfer?</h2>
                        <p class="mt-1 text-ink-muted">Kirim gambar buktinya. Sekben Umum yang memeriksa.</p>
                    </div>
                    @include('kas.unggah')
                </section>
            </div>
        @else
            @php
                $latar = [
                    'terkirim' => 'bg-state-paid-latar text-state-paid',
                    'lunas' => 'bg-state-paid-latar text-state-paid',
                    'ditolak' => 'bg-state-late-latar text-state-late',
                    'mulai' => 'bg-surface text-ink',
                ][$keadaan];
            @endphp

            <section class="relative mx-auto flex max-w-[620px] flex-col items-center gap-5 rounded-lembar px-6 py-10 text-center md:px-10 {{ $latar }}">
                @if (in_array($keadaan, ['terkirim', 'lunas'], true))
                    <img data-kabar-bayar="baik" src="{{ asset('gambar/gulungan.webp') }}" alt="" width="180" height="180" class="size-[180px] rounded-[56px]">
                @elseif ($keadaan === 'ditolak')
                    <div data-kabar-bayar="tolak" class="grid size-[120px] place-items-center rounded-full bg-state-late text-surface"><x-ikon nama="silang" class="size-16" /></div>
                @else
                    <img data-kabar-bayar="mulai" src="{{ asset('gambar/jam-pasir.webp') }}" alt="" width="180" height="180" class="size-[180px] rounded-[56px]">
                @endif

                @if ($keadaan === 'terkirim')
                    <h2 class="font-judul text-judul-bagian text-balance">Bukti sudah terkirim</h2>
                    <p>{{ $rupiah($bayar->nominal_diharapkan) }} untuk {{ $untuk }} sedang diperiksa Sekben Umum. Kamu tidak perlu mengirim ulang.</p>
                    @if ($bayar->bukti_path)
                        <a href="{{ route('kas.bukti', $bayar) }}" class="flex min-h-12 items-center font-bold underline underline-offset-4">Lihat gambar yang kukirim</a>
                    @endif
                    <x-tombol :href="$kembali" jenis="gelap" class="w-full">{{ $namaKembali }}</x-tombol>
                @elseif ($keadaan === 'lunas')
                    <h2 class="font-judul text-judul-bagian text-balance">Sudah lunas</h2>
                    <p>Pembayaran {{ $untuk }} sudah diterima. Terima kasih.</p>
                    <x-tombol :href="route('kas.kuitansi', $tagihan)" jenis="terang" class="w-full">Lihat kuitansi</x-tombol>
                    <x-tombol :href="$kembali" jenis="gelap" class="w-full">{{ $namaKembali }}</x-tombol>
                @elseif ($keadaan === 'ditolak')
                    <h2 class="font-judul text-judul-bagian text-balance">{{ $bayar->status === 'dibatalkan' ? 'Pembayaranmu perlu dicek lagi' : 'Bukti belum bisa diterima' }}</h2>
                    <div class="w-full rounded-kartu bg-surface px-5 py-4 text-left text-ink">
                        <p class="text-label text-ink-muted">Alasan dari Sekben Umum</p>
                        <p class="font-bold">{{ $bayar->catatan }}</p>
                    </div>

                    <div class="w-full rounded-kartu bg-surface p-5">
                        <p class="mb-4 text-left text-ink">Kalau uangnya sudah kamu transfer, kirim gambar yang lebih jelas. Tidak perlu transfer lagi.</p>
                        @include('kas.unggah')
                    </div>

                    @if ($adaQris)
                        <form method="POST" action="{{ route('kas.qris.buat', $tagihan) }}" class="w-full">
                            @csrf
                            <x-tombol jenis="terang" class="w-full">Aku belum bayar, pakai QRIS</x-tombol>
                        </form>
                    @else
                        <form method="POST" action="{{ route('kas.kode', $tagihan) }}" class="w-full">
                            @csrf
                            <x-tombol jenis="terang" class="w-full">Aku belum transfer, minta kode baru</x-tombol>
                        </form>
                    @endif
                @else
                    <h2 class="font-judul text-judul-bagian text-balance">{{ $rupiah($tagihan->nominal_tagihan) }}</h2>

                    @if ($adaQris)
                        <p>Pindai satu kode, jumlahnya sudah terisi, dan tagihanmu lunas sendiri begitu uangnya masuk.</p>
                        <form method="POST" action="{{ route('kas.qris.buat', $tagihan) }}" class="w-full">
                            @csrf
                            <x-tombol class="w-full">Bayar dengan QRIS</x-tombol>
                        </form>

                        @if ($kantongSiap)
                            <details class="w-full rounded-kartu bg-canvas px-5 text-left">
                                <summary class="flex min-h-14 cursor-pointer items-center font-bold">Pakai transfer biasa</summary>
                                <form method="POST" action="{{ route('kas.kode', $tagihan) }}" class="pb-5">
                                    @csrf
                                    <p class="mb-4">Buktinya kamu kirim sendiri, lalu diperiksa Sekben Umum.</p>
                                    <x-tombol jenis="gelap" class="w-full">Minta kode bayar</x-tombol>
                                </form>
                            </details>
                        @endif
                    @elseif ($kantongSiap)
                        <p>Kamu akan mendapat jumlah transfer dengan dua angka kode di belakangnya, berlaku {{ Setting::nilai('kode_berlaku_jam') }} jam. Kalau pernah minta kode sebelumnya, jangan pakai jumlah yang lama.</p>
                        <form method="POST" action="{{ route('kas.kode', $tagihan) }}" class="w-full">
                            @csrf
                            <x-tombol class="w-full">Minta kode bayar</x-tombol>
                        </form>
                    @else
                        <p>Tujuan transfernya belum diisi pengurus. Jangan transfer dulu, tunggu kabar dari pengurus.</p>
                    @endif

                    <details class="w-full rounded-kartu bg-canvas px-5 text-left" @if ($errors->has('bukti')) open @endif>
                        <summary class="flex min-h-14 cursor-pointer items-center font-bold">Sudah telanjur transfer?</summary>
                        <div class="pb-5">@include('kas.unggah')</div>
                    </details>
                @endif

                @if ($tautanPengurus && $keadaan !== 'lunas')
                    <a href="{{ $tautanPengurus }}" target="_blank" rel="noopener" class="flex min-h-12 items-center font-bold underline underline-offset-4">Hubungi pengurus</a>
                @endif
            </section>
        @endif
    </div>
</x-layout.portal>
