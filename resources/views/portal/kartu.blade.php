@php
    $judul = $member->berkartuWarga() ? 'Kartu Tanda Warga' : 'Kartu Siswa';
@endphp

<x-layout.portal :judul="$judul" aktif="saya">
    <x-kepala-portal :judul="$judul" :pengantar="$milikku ? 'Tunjukkan dari HP. Yang memindai QR-nya melihat kartumu masih berlaku atau tidak.' : 'Milik '.$member->user->nama.'.'" :kembali="$milikku ? route('profil-saya') : url('/admin/anggota')" />

    <x-lembar class="grid items-start gap-5 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)] lg:gap-7">
        @if (session('status'))
            <p role="status" class="rounded-kontrol bg-state-paid-latar px-5 py-4 font-semibold text-state-paid lg:col-span-full">{{ session('status') }}</p>
        @endif

            <div class="flex flex-col gap-5">
                <x-kartu-silat data-kartu :$member :$qr :foto="$member->foto_kartu ? route('kartu.foto', ['member' => $member, 'v' => substr(md5($member->foto_kartu), 0, 8)]) : null" />

                @unless ($member->berkartuWarga())
                    <p>Warna kartunya mengikuti sabuk. Begitu disahkan, ia berganti menjadi Kartu Tanda Warga.</p>
                @endunless

                @if ($member->berkartuWarga())
                    <p class="rounded-kontrol px-5 py-4 {{ $sah ? 'bg-state-paid-latar text-state-paid' : 'bg-state-due-latar text-state-due' }}">@if ($sah)<strong>Disahkan {{ $member->disahkan_oleh }}</strong>, Guru Besar, {{ $member->disahkan_pada->translatedFormat('j F Y') }}. Parafnya terbaca saat QR dipindai.@elseif (App\Support\Pengesahan::siap($member))<strong>Menunggu pengesahan Guru Besar.</strong> Kartunya bisa diunduh sesudah disahkan.@else<strong>Belum bisa disahkan.</strong> Nomor warga, sabuk, atau tanggal pengesahannya belum lengkap. Hubungi pengurus.@endif</p>
                @endif

                @if ($sah || ! $member->berkartuWarga())
                <div x-data="unduhKartu('{{ Str::slug($judul.' '.($member->no_warga ?? $member->nia)) }}.png')" class="flex flex-col gap-3">
                    <x-tombol tipe="button" x-on:click="unduh()" x-bind:disabled="sibuk"><span x-text="sibuk ? 'Menyiapkan gambar' : 'Unduh kartu'">Unduh kartu</span></x-tombol>
                    <p x-show="galat" x-text="galat" x-cloak role="alert" class="font-semibold text-state-late"></p>
                </div>
                @endif
            </div>

            <div class="flex flex-col gap-5">
                <section aria-labelledby="judul-foto" class="rounded-kartu bg-surface p-6" x-data="fotoKartu()">
                    <h2 id="judul-foto" class="font-judul text-[24px] font-bold">{{ $member->foto_kartu ? 'Ganti foto' : 'Pasang foto' }}</h2>
                    <p class="mt-2">Foto setengah badan memakai seragam, latar polos. Kartunya langsung jadi.</p>

                    <form x-ref="formulir" x-on:submit="simpan($event)" method="POST" action="{{ route('kartu.foto.pasang', $member) }}" enctype="multipart/form-data" class="mt-4 flex flex-col gap-4">
                        @csrf
                        <label class="tekan relative flex min-h-14 cursor-pointer items-center justify-center gap-3 rounded-full border-2 border-malam px-6 font-bold focus-within:outline-3 focus-within:outline-offset-2 focus-within:outline-action">
                            <x-ikon nama="foto" /><span x-text="gambar ? 'Pilih foto lain' : 'Pilih foto'">Pilih foto</span>
                            <input x-ref="berkas" x-on:change="pilih($event)" type="file" name="foto" accept="image/jpeg,image/png,image/webp" required class="absolute inset-0 cursor-pointer opacity-0">
                        </label>
                        @error('foto')<p role="alert" class="font-semibold text-state-late">{{ $message }}</p>@enderror
                        <p x-show="galat" x-text="galat" x-cloak role="alert" class="font-semibold text-state-late"></p>

                        <div x-show="gambar" x-cloak class="flex flex-col gap-4">
                            <canvas x-ref="bingkai" width="520" height="800" tabindex="0" role="img" aria-label="Foto di bingkai kartu. Geser dengan jari atau tombol panah."
                                x-on:pointerdown="$el.setPointerCapture($event.pointerId)" x-on:pointermove="tarik($event)"
                                x-on:keydown.left.prevent="geser(16, 0)" x-on:keydown.right.prevent="geser(-16, 0)" x-on:keydown.up.prevent="geser(0, 16)" x-on:keydown.down.prevent="geser(0, -16)"
                                class="mx-auto w-52 cursor-grab touch-none {{ $member->berkartuWarga() ? 'segi-enam-tegak' : 'rounded-[20px_20px_44px_20px]' }} active:cursor-grabbing"></canvas>
                            <label class="flex flex-col gap-2 font-bold">Perbesar
                                <input type="range" min="1" max="3" step="0.02" x-model.number="zum" x-on:input="gambarkan()" class="h-12 w-full accent-[var(--color-nila)]">
                            </label>
                            <p class="text-center text-label text-ink-muted">Geser fotonya sampai wajahnya di tengah.</p>
                        </div>
                        <x-tombol x-show="gambar" x-cloak x-bind:disabled="kirim">Pasang di kartu</x-tombol>
                    </form>

                    @if ($member->foto_kartu)
                        <form method="POST" action="{{ route('kartu.foto.hapus', $member) }}" class="mt-2 text-center">
                            @csrf
                            @method('DELETE')
                            <button class="min-h-12 cursor-pointer px-4 font-bold underline underline-offset-4">Hapus foto</button>
                        </form>
                    @endif
                    <p class="mt-3 text-label text-ink-muted">Fotonya hanya dilihat {{ $milikku ? 'kamu' : 'pemiliknya' }} dan pengurus. Orang yang memindai QR tidak melihatnya.</p>
                </section>

        @if ($milikku)
            <section aria-labelledby="judul-qr" class="rounded-kartu bg-surface-alt p-6">
                <h2 id="judul-qr" class="font-judul text-[24px] font-bold">Yang terlihat saat dipindai</h2>
                <p class="mt-2">{{ $member->berkartuWarga() ? 'Nama, NIW, kedudukan, ranting, dan paraf Guru Besar.' : 'Nama, nomor induk, sabuk, dan rantingmu.' }} Nomor HP dan urusan kas tidak ikut.</p>
                <p class="mt-3">Kalau gambar kartumu tersebar, ganti kodenya.</p>
                <form method="POST" action="{{ route('kartu.ganti') }}" class="mt-5">
                    @csrf
                    <x-tombol jenis="gelap">Ganti kode QR</x-tombol>
                </form>
            </section>
        @endif
            </div>
    </x-lembar>
</x-layout.portal>
