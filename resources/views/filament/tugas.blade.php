<ul>
    @foreach ($tugas as $t)
        <li class="flex items-center gap-4 border-line py-3.5 not-last:border-b">
            <p class="min-w-0 flex-1 text-isi">@if ($t['jumlah'])<strong class="font-judul text-[24px] leading-none font-bold">{{ $t['jumlah'] }}</strong> @endif{{ $t['judul'] }}</p>
            <a {{ Filament\Support\generate_href_html($t['alamat']) }} class="tombol-tugas" aria-label="{{ $t['tombol'] }}, {{ $t['judul'] }}">{{ $t['tombol'] }}</a>
        </li>
    @endforeach
</ul>
