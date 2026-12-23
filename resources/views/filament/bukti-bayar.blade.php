@php
    /** @var \App\Models\Payment $pembayaran */
    $tagihan = $pembayaran->invoice;
    $rupiah = fn (?int $n) => $n === null ? 'Belum diperiksa' : 'Rp'.number_format($n, 0, ',', '.');
@endphp

{{-- Gaya ditulis langsung karena panel Filament tidak memuat Tailwind aplikasi. --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:24px;font-size:16px;line-height:1.5">
    <div>
        @if ($pembayaran->bukti_path)
            <a href="{{ route('kas.bukti', $pembayaran) }}" target="_blank" rel="noopener">
                <img src="{{ route('kas.bukti', $pembayaran) }}" alt="Bukti transfer {{ $tagihan->user->nama }}"
                    style="width:100%;max-height:60vh;object-fit:contain;border-radius:12px;background:#eef1f8">
            </a>
            <p style="margin-top:8px">Ketuk gambar untuk memperbesar.</p>
        @elseif ($pembayaran->metode === 'qris')
            <p>Dibayar lewat QRIS dan dipastikan langsung oleh Midtrans, jadi tidak ada gambar bukti.</p>
        @else
            <p>Tidak ada gambar, dicatat langsung oleh Sekben.</p>
        @endif
    </div>

    <div style="display:flex;flex-direction:column;gap:16px">
        @foreach ($pembayaran->status === 'menunggu' ? $pembayaran->peringatan() : [] as $pesan)
            <p role="alert" style="background:#fff1d6;color:#4a2c00;border-radius:12px;padding:12px 16px;font-weight:600">{{ $pesan }}</p>
        @endforeach

        <dl style="display:grid;grid-template-columns:auto 1fr;gap:8px 16px">
            <dt>Untuk</dt>
            <dd style="font-weight:600">{{ $tagihan->labelUntuk() }}</dd>
            @foreach ($tagihan->items as $item)
                <dt>{{ $item->deskripsi }}</dt>
                <dd style="{{ $item->dihapuskan ? 'text-decoration:line-through' : '' }}">{{ $rupiah($item->nominal) }}</dd>
            @endforeach
            <dt>Total tagihan</dt>
            <dd style="font-weight:600">{{ $rupiah($tagihan->nominal_tagihan) }}</dd>
            <dt>Seharusnya ditransfer</dt>
            <dd style="font-weight:700;font-size:20px">{{ $rupiah($pembayaran->nominal_diharapkan) }}</dd>
            <dt>Uang masuk</dt>
            <dd>{{ $rupiah($pembayaran->nominal_diterima) }}</dd>
            <dt>Dikirim</dt>
            <dd>{{ $pembayaran->created_at->translatedFormat('j F Y, H:i') }}</dd>
            @if ($pembayaran->catatan)
                <dt>Catatan</dt>
                <dd>{{ $pembayaran->catatan }}</dd>
            @endif
        </dl>
    </div>
</div>
