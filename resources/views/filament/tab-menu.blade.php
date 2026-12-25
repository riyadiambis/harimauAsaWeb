@if ($tab = App\Support\MenuPanel::tab())
    @php($terbuka = collect($tab['lain'])->firstWhere('aktif', true))
    <nav aria-label="Halaman sejenis" class="tab-menu">
        <div class="tab-utama" x-data x-init="$nextTick(() => { const t = $el.querySelector('[aria-current]'); if (t) $el.scrollLeft = t.offsetLeft - ($el.clientWidth - t.offsetWidth) / 2 })">
            {{-- Di laptop semuanya muat, jadi "Lainnya" hanya ada di layar kecil. --}}
            @foreach ([...$tab['utama'], ...$tab['lain']] as $t)
                <a {{ Filament\Support\generate_href_html($t['alamat']) }} @if ($t['aktif']) aria-current="page" @endif @class(['tab-lebar' => $loop->index >= count($tab['utama'])])>{{ $t['tulisan'] }}@if ($t['jumlah'])<span class="tab-jumlah">{{ $t['jumlah'] }}<span class="sr-only"> menunggu</span></span>@endif</a>
            @endforeach
        </div>
        @if ($tab['lain'])
            <details class="tab-lain" x-data x-on:click.outside="$el.open = false" x-on:keydown.escape="$el.open = false">
                <summary @if ($terbuka) data-aktif @endif>{{ $terbuka['tulisan'] ?? 'Lainnya' }}<x-ikon nama="lanjut" class="size-5 rotate-90" /></summary>
                <ul>
                    @foreach ($tab['lain'] as $t)
                        <li><a {{ Filament\Support\generate_href_html($t['alamat']) }} @if ($t['aktif']) aria-current="page" @endif>{{ $t['tulisan'] }}</a></li>
                    @endforeach
                </ul>
            </details>
        @endif
    </nav>
@endif
