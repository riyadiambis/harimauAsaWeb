{{-- Dipakai di tiga keadaan: sedang transfer, telanjur transfer, dan bukti ditolak. --}}
<form
    method="POST"
    action="{{ route('kas.bukti.kirim', $tagihan) }}"
    enctype="multipart/form-data"
    x-data="unggahBukti({{ 4 * 1024 * 1024 }})"
    @submit="mengirim = true"
    class="flex flex-col gap-4 text-left text-ink"
>
    @csrf

    <div>
        <p class="font-bold">Gambar bukti transfer</p>
        <p id="bukti-keterangan" class="text-label text-ink-muted">Tangkapan layar dari aplikasi bank. Nominal, tanggal, dan nama penerimanya harus kelihatan.</p>
    </div>

    {{-- Kolom berkasnya disembunyikan dari mata saja: tulisannya mengikuti bahasa
         browser. Ia tetap bisa dicapai papan ketik dan pembaca layar. --}}
    <input id="bukti" name="bukti" type="file" accept="image/jpeg,image/png,image/webp" required aria-describedby="bukti-keterangan bukti-galat" @change="pilih" class="peer sr-only">
    <label for="bukti" class="tekan flex min-h-14 cursor-pointer items-center justify-center rounded-kontrol border-2 border-dashed border-line-kontrol bg-canvas px-4 text-center font-bold peer-focus-visible:outline-3 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-action"><span x-text="gambar ? 'Ganti gambar' : 'Pilih gambar bukti'">Pilih gambar bukti</span></label>

    <p id="bukti-galat" role="alert" class="text-label font-semibold text-state-late empty:hidden" x-text="galat || @js($errors->first('bukti'))">{{ $errors->first('bukti') }}</p>

    <template x-if="gambar">
        <img :src="gambar" alt="Gambar yang akan dikirim" class="max-h-[320px] w-full rounded-kontrol bg-surface-alt object-contain">
    </template>

    <x-tombol jenis="gelap" x-bind:disabled="mengirim" class="w-full disabled:cursor-wait">
        <span x-text="mengirim ? 'Mengirim...' : 'Kirim bukti'">Kirim bukti</span>
    </x-tombol>
</form>
