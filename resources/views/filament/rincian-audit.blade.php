<div style="font-size:16px;line-height:1.5">
    <p>{{ $log->created_at->translatedFormat('j F Y, H:i') }}, oleh {{ $log->actor?->nama ?? 'sistem' }}</p>

    @if ($log->alasan)
        <p style="margin-top:12px"><strong>Alasan:</strong> {{ $log->alasan }}</p>
    @endif

    <div style="overflow-x:auto;margin-top:16px">
        <table style="width:100%;border-collapse:collapse;text-align:left">
            <thead>
                <tr>
                    @foreach (['Bagian', 'Sebelum', 'Sesudah'] as $judul)
                        <th scope="col" style="padding:8px 16px 8px 0;font-weight:700">{{ $judul }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($rincian as $baris)
                    <tr style="border-top:1px solid rgba(120,130,160,.35)">
                        <th scope="row" style="padding:8px 16px 8px 0;font-weight:600">{{ $baris['kolom'] }}</th>
                        <td style="padding:8px 16px 8px 0">{{ $baris['sebelum'] }}</td>
                        <td style="padding:8px 0">{{ $baris['sesudah'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
