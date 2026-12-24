@if ($tab = App\Support\MenuPanel::tab())
    <nav aria-label="Halaman sejenis" class="tab-menu">
        @foreach ($tab as $t)
            <a {{ Filament\Support\generate_href_html($t['alamat']) }} @if ($t['aktif']) aria-current="page" @endif>{{ $t['tulisan'] }}@if ($t['jumlah'])<span class="tab-jumlah" aria-label="{{ $t['jumlah'] }} menunggu">{{ $t['jumlah'] }}</span>@endif</a>
        @endforeach
    </nav>
@endif
