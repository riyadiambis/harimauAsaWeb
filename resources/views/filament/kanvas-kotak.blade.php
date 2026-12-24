@php($boleh = auth()->user()->can('update', $j))
@php($orang = $j->pemegang())

<div wire:key="kanvas-{{ $j->id }}" @class(['kanvas-kotak', $j->pendamping ? 'susun-damping' : 'susun-t'.min($tingkat, 3)])
    style="left: {{ $letak[$j->id]['x'] }}px; top: {{ $letak[$j->id]['y'] }}px" :style="gaya({{ $j->id }})"
    :class="{ 'kanvas-bawa': bawa === {{ $j->id }}, 'kanvas-tuju': sambung?.tuju === '{{ $j->id }}' }"
    x-on:pointerdown="mulaiGeser($event, {{ $j->id }})">
    <button type="button" class="kanvas-teks" x-on:keydown="tombol($event, {{ $j->id }})" @if ($boleh) x-on:click="buka({{ $j->id }})" @endif aria-label="{{ $boleh ? 'Ubah ' : '' }}{{ $j->nama_jabatan }}, {{ $orang ?? 'belum diisi' }}. Tombol panah menggeser kotaknya.">
        <span>{{ $j->nama_jabatan }}</span>
        <strong @class(['susun-hampa' => $orang === null])>{{ $orang ?? ($boleh ? 'Pilih orangnya' : 'Belum diisi') }}</strong>
        @if ($usulan->has($j->id))<span class="kanvas-hak">Diusulkan: {{ $usulan[$j->id]->calon->nama }}</span>
        @elseif ($j->pucuk)<span class="kanvas-hak">Jabatan pusat</span>
        @elseif ($j->merangkap)<span class="kanvas-hak">Merangkap {{ $j->merangkap }}</span>
        @elseif ($j->hak)<span class="kanvas-hak">Hak: {{ implode(', ', App\Support\Hak::ringkas($j->hak)) }}</span>@endif
    </button>
    <button type="button" class="kanvas-tambah" x-on:pointerdown="mulaiSambung($event, {{ $j->id }})" x-on:click="tambah({{ $j->id }})" title="Klik: tambah bawahan. Tarik ke kotak lain: jadikan bawahan" aria-label="Tambah bawahan {{ $j->nama_jabatan }}"><x-filament::icon icon="heroicon-o-plus" /></button>
</div>

@foreach ($j->children as $anak)
    @include('filament.kanvas-kotak', ['j' => $anak, 'tingkat' => $tingkat + 1])
@endforeach
