@php($orang = $getRecord())
{{-- Hanya di HP: tiga pilihannya baru muncul sesudah dicentang. Centang dibaca CSS, jadi tidak hilang saat Livewire memuat ulang. --}}
<div class="sel-ringkas-isi">
    <p>{{ $orang->labelTingkatan() }}, {{ $orang->ranting?->nama ?? 'ranting belum ditentukan' }}{{ in_array($orang->status, ['aktif', 'pending'], true) ? '' : ', '.$orang->labelStatus() }}</p>
    <label>
        <input type="checkbox" class="sel-buka" aria-label="Ganti sabuk, status, atau ranting {{ $orang->user?->nama }}">
        <span>Ganti sabuk, status, ranting</span>
    </label>
</div>
