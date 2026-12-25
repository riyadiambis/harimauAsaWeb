@props(['member'])

{{-- BR-64: QR yang berganti terus, supaya tangkapan layarnya tidak bisa dipakai orang lain. --}}
<div x-data="qrLangsung('{{ route('kartu.langsung') }}')">
    <x-tombol type="button" x-on:click="buka()" class="w-full">Tunjukkan QR</x-tombol>

    <dialog x-ref="layar" x-on:close="tutup()" x-on:click.self="$el.close()" aria-labelledby="judul-qr-langsung" class="tanya m-auto w-[min(92vw,420px)] rounded-kartu bg-surface p-6 text-center text-ink backdrop:bg-malam/80">
        <h2 id="judul-qr-langsung" class="font-judul text-[26px] leading-tight font-bold text-balance wrap-break-word">{{ $member->user->nama }}</h2>
        <p class="text-ink-muted">{{ $member->berkartuWarga() ? $member->kedudukan() : 'Siswa, belum Warga' }}</p>

        <div class="mx-auto mt-4 aspect-square w-full max-w-[320px]">
            <img x-show="qr" x-cloak :src="qr" alt="QR-mu, berlaku sebentar" class="size-full">
            <p x-show="!qr" x-text="galat || 'Menyiapkan QR'" role="status" class="grid size-full place-items-center rounded-kontrol bg-canvas p-6 font-semibold"></p>
        </div>

        <div aria-hidden="true" class="mx-auto mt-3 h-2 max-w-[320px] overflow-hidden rounded-full bg-surface-alt"><span x-ref="sisa" class="block h-full origin-left rounded-full bg-action"></span></div>
        <p class="mt-3">QR ini berganti terus. Tangkapan layarnya cepat tidak berlaku.</p>
        <x-tombol type="button" jenis="malam" x-on:click="$refs.layar.close()" class="mt-5 w-full">Tutup</x-tombol>
    </dialog>
</div>
