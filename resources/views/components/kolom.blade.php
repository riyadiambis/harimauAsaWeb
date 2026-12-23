@props([
    'nama',
    'label',
    'tipe' => 'text',
    'nilai' => null,
    'keterangan' => null,
    'galat' => true,
])

@php
    $bermasalah = $galat && $errors->has($nama);
    $penjelas = trim(($keterangan ? "{$nama}-keterangan " : '').($bermasalah ? "{$nama}-galat" : ''));
@endphp

{{-- Jarak antar elemen pakai gap di parent, bukan margin per anak. --}}
<div class="flex flex-col gap-1.5">
    <label for="{{ $nama }}" class="text-label font-semibold text-ink">{{ $label }}</label>

    <input
        id="{{ $nama }}"
        name="{{ $nama }}"
        type="{{ $tipe }}"
        @if ($tipe !== 'password') value="{{ $nilai }}" @endif
        @if ($penjelas) aria-describedby="{{ $penjelas }}" @endif
        @if ($bermasalah) aria-invalid="true" @endif
        {{ $attributes->merge([
            'class' => 'h-14 w-full rounded-kontrol border-2 bg-surface px-4 text-isi text-ink '.($bermasalah ? 'border-state-late' : 'border-line-kontrol'),
        ]) }}
    >

    {{ $slot }}

    @if ($keterangan)
        <p id="{{ $nama }}-keterangan" class="text-label text-ink-muted">{{ $keterangan }}</p>
    @endif

    @if ($bermasalah)
        <p id="{{ $nama }}-galat" class="text-label font-semibold text-state-late">{{ $errors->first($nama) }}</p>
    @endif
</div>
