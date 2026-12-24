@php($boleh = auth()->user()->can('update', $j))
@php($orang = $j->pemegang())
@php($sejajar = $sejajar->where('pendamping', $j->pendamping))

<li wire:key="jabatan-{{ $j->id }}">
    <div @class(['susun-kotak', $j->pendamping ? 'susun-damping' : 'susun-t'.min($tingkat, 3)])>
        <button type="button" class="susun-isi" @if ($boleh) wire:click="mountAction('ubah', { id: {{ $j->id }} })" aria-label="Ubah {{ $j->nama_jabatan }}, {{ $orang ?? 'belum diisi' }}" @else disabled @endif>
            <span>{{ $j->nama_jabatan }}</span>
            <strong @class(['susun-hampa' => $orang === null])>{{ $orang ?? 'Pilih orangnya' }}</strong>
            @if ($usulan->has($j->id))<span class="susun-hak">Diusulkan: {{ $usulan[$j->id]->calon->nama }}</span>@endif
            @if ($j->pucuk)<span class="susun-hak">Jabatan pusat</span>
        @elseif ($j->merangkap)<span class="susun-hak">Merangkap {{ $j->merangkap }}</span>
        @elseif ($j->hak)<span class="susun-hak">Hak: {{ implode(', ', App\Support\Hak::ringkas($j->hak)) }}</span>@endif
        </button>
        <div class="susun-alat">
            @if ($boleh && ! $sejajar->first()->is($j))<button type="button" class="susun-geser" wire:click="geser({{ $j->id }}, -1)" aria-label="Geser {{ $j->nama_jabatan }} lebih dulu"><x-filament::icon icon="heroicon-o-chevron-left" /></button>@endif
            <button type="button" class="susun-tambah" wire:click="mountAction('tambah', { atasan: {{ $j->id }} })" aria-label="Tambah bawahan {{ $j->nama_jabatan }}"><x-filament::icon icon="heroicon-o-plus" /> Bawahan</button>
            @if ($boleh && ! $sejajar->last()->is($j))<button type="button" class="susun-geser" wire:click="geser({{ $j->id }}, 1)" aria-label="Geser {{ $j->nama_jabatan }} lebih akhir"><x-filament::icon icon="heroicon-o-chevron-right" /></button>@endif
        </div>
    </div>
    @if ($j->children->isNotEmpty())
        <ul>
            @foreach ($j->children as $anak)
                @include('filament.susun-kotak', ['j' => $anak, 'tingkat' => $tingkat + 1, 'sejajar' => $j->children])
            @endforeach
        </ul>
    @endif
</li>
