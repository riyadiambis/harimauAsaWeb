@props(['label' => 'Kata sandi', 'keterangan' => null])

{{-- Bisa dilihat sebelum dikirim, jadi tidak perlu diketik dua kali. --}}
<div x-data="{ lihat: false }">
    <x-kolom nama="password" :label="$label" tipe="password" :keterangan="$keterangan" x-bind:type="lihat ? 'text' : 'password'" {{ $attributes }}>
        <button type="button" x-cloak x-on:click="lihat = ! lihat" x-text="lihat ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'" class="-my-1 min-h-12 cursor-pointer self-start text-label font-bold text-brand underline underline-offset-4"></button>
    </x-kolom>
</div>
