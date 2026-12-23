@props(['status'])

@php
    [$label, $warna] = [
        'lunas' => ['Lunas', 'bg-state-paid-latar text-state-paid'],
        'menunggu_verifikasi' => ['Diperiksa', 'bg-state-wait-latar text-state-wait'],
        'pending' => ['Belum bayar', 'bg-state-due-latar text-state-due'],
    ][$status];
@endphp

<span class="flex-none rounded-[14px] px-3 py-1.5 text-label font-bold {{ $warna }}">{{ $label }}</span>
