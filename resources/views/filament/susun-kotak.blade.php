@php($boleh = auth()->user()->can('update', $j))
@php($orang = $j->pemegang())

<li wire:key="jabatan-{{ $j->id }}">
    <div @class(['susun-kotak', 'susun-t'.min($tingkat, 3)])
        :class="{ 'susun-tuju': atas === {{ $j->id }} && bawa !== {{ $j->id }}, 'susun-bawa': bawa === {{ $j->id }} }"
        @if ($boleh) draggable="true" x-on:dragstart="bawa = {{ $j->id }}; $event.dataTransfer.effectAllowed = 'move'; $event.dataTransfer.setData('text/plain', '{{ $j->id }}')" x-on:dragend="bawa = null; atas = null" @endif
        x-on:dragover.prevent="atas = {{ $j->id }}" x-on:dragleave="if (atas === {{ $j->id }} && ! $el.contains($event.relatedTarget)) atas = null"
        x-on:drop.prevent="if (bawa && bawa !== {{ $j->id }}) $wire.pindah(bawa, {{ $j->id }}); bawa = null; atas = null">
        <button type="button" class="susun-isi" @if ($boleh) wire:click="mountAction('ubah', { id: {{ $j->id }} })" aria-label="Ubah {{ $j->nama_jabatan }}, {{ $orang ?? 'belum diisi' }}" @else disabled @endif>
            <span>{{ $j->nama_jabatan }}</span>
            <strong @class(['susun-hampa' => $orang === null])>{{ $orang ?? 'Pilih orangnya' }}</strong>
            @if ($j->hak)<span class="susun-hak">Hak: {{ collect($j->hak)->map(fn (string $h): string => strtok(App\Support\HakJabatan::PILIHAN[$h] ?? $h, ','))->join(', ', ' dan ') }}</span>@endif
        </button>
        <div class="susun-alat">
            @if ($boleh && ! $loop->first)<button type="button" class="susun-geser" wire:click="geser({{ $j->id }}, -1)" aria-label="Geser {{ $j->nama_jabatan }} lebih dulu"><x-filament::icon icon="heroicon-o-chevron-left" /></button>@endif
            <button type="button" class="susun-tambah" wire:click="mountAction('tambah', { atasan: {{ $j->id }} })" aria-label="Tambah bawahan {{ $j->nama_jabatan }}"><x-filament::icon icon="heroicon-o-plus" /> Bawahan</button>
            @if ($boleh && ! $loop->last)<button type="button" class="susun-geser" wire:click="geser({{ $j->id }}, 1)" aria-label="Geser {{ $j->nama_jabatan }} lebih akhir"><x-filament::icon icon="heroicon-o-chevron-right" /></button>@endif
        </div>
    </div>
    @if ($j->children->isNotEmpty())
        <ul>
            @foreach ($j->children as $anak)
                @include('filament.susun-kotak', ['j' => $anak, 'tingkat' => $tingkat + 1, 'loop' => $loop])
            @endforeach
        </ul>
    @endif
</li>
