<x-filament-panels::page>
    @if ($semuaPeriode->isEmpty())
        <div class="susun-kosong">
            <p>Belum ada masa kepengurusan. Buat dulu, baru susun jabatannya.</p>
            <x-filament::button tag="a" :href="App\Filament\Resources\Periode\PeriodeResource::getUrl()">Buka Masa jabatan</x-filament::button>
        </div>
    @else
        <div class="susun-atas">
            <p>Ketuk kotaknya untuk mengganti orang atau haknya.<span class="susun-tarik"> Tarik ke kotak lain untuk memindahkan atasannya.</span></p>
            @if ($semuaPeriode->count() > 1)
                <label>Masa kepengurusan
                    <select wire:model.live="periode">
                        @foreach ($semuaPeriode as $p)<option value="{{ $p->id }}">{{ $p->nama }}{{ $p->aktif ? ' (aktif)' : '' }}</option>@endforeach
                    </select>
                </label>
            @endif
        </div>

        <div class="susun-wadah" x-data="{ bawa: null, atas: null }">
            <ul class="susun">
                @foreach ($bagan as $j)
                    @include('filament.susun-kotak', ['j' => $j, 'tingkat' => 0, 'loop' => $loop])
                @endforeach
            </ul>
            @if ($bagan->isEmpty())
                <x-filament::button wire:click="mountAction('tambah')">Tambah jabatan pertama</x-filament::button>
            @endif
        </div>

        @if ($bagan->isNotEmpty())
            <div><x-filament::button color="gray" wire:click="mountAction('tambah')">Tambah jabatan paling atas</x-filament::button></div>
        @endif
    @endif
</x-filament-panels::page>
