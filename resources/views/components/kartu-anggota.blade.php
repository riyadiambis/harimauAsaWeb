@props(['member', 'sabuk', 'qr' => null])

<article {{ $attributes->merge(['class' => 'relative isolate mx-auto w-full max-w-[420px] overflow-hidden rounded-kartu bg-malam text-surface']) }}>
    <img src="{{ $sabuk['gambar'] }}" alt="" width="640" height="485" class="absolute -right-10 top-5 -z-10 h-auto w-[64%] opacity-25">
    <div class="p-6">
        <x-logo />
        <p class="mt-9 font-judul text-[30px] leading-tight font-bold text-balance wrap-break-word">{{ $member->user->nama }}</p>
        <p class="mt-1 text-[20px] font-bold tabular-nums">{{ $member->nia }}</p>

        <div class="mt-6 flex items-end justify-between gap-4">
            <dl class="min-w-0">
                <dt class="text-label text-awan">Tingkat</dt>
                <dd class="font-bold">{{ $member->labelTingkatKeanggotaan() }}</dd>
                <dt class="mt-3 text-label text-awan">Ranting</dt>
                <dd class="font-bold">{{ $member->ranting?->nama ?? 'Belum ditentukan' }}</dd>
            </dl>
            @if ($qr)
                <img src="{{ $qr }}" alt="Kode QR untuk memeriksa kartu ini" width="150" height="150" class="size-[150px] flex-none rounded-kontrol bg-surface p-1">
            @endif
        </div>
    </div>
    <p class="flex items-center gap-3 bg-nila px-6 py-4 font-bold"><span aria-hidden="true" class="h-4 w-12 flex-none rounded-[4px] border-2 border-surface {{ $sabuk['warna'] }}"></span>Sabuk {{ $sabuk['nama'] }}</p>
</article>
