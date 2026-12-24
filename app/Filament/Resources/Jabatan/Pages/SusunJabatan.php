<?php

namespace App\Filament\Resources\Jabatan\Pages;

use App\Filament\Resources\Jabatan\JabatanResource;
use App\Filament\Resources\Jabatan\Schemas\JabatanForm;
use App\Models\Jabatan;
use App\Models\PeriodeKepengurusan;
use App\Models\Ranting;
use App\Models\User;
use App\Models\UsulanJabatan;
use App\Support\Pucuk;
use App\Support\TataBagan;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Url;

/**
 * BR-51: susunan pengurus diubah langsung di bagannya.
 *
 * Semua perubahan tetap lewat model dan JabatanPolicy, jadi pagar lingkaran
 * atasan (B-19), riwayat, dan hak akses jabatan (BR-50) berlaku seperti biasa.
 */
class SusunJabatan extends Page
{
    protected static string $resource = JabatanResource::class;

    protected static ?string $title = 'Susunan pengurus';

    protected string $view = 'filament.susun-jabatan';

    #[Url]
    public int|string|null $periode = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', Jabatan::class);
        $this->periode = PeriodeKepengurusan::find($this->periode)?->id
            ?? PeriodeKepengurusan::orderByDesc('aktif')->orderByDesc('tahun_mulai')->value('id');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('tabel')->label('Lihat sebagai tabel')->color('gray')->url(JabatanResource::getUrl('tabel')),
        ];
    }

    public function tambahAction(): Action
    {
        return $this->formulir(Action::make('tambah'))
            ->modalHeading(fn (array $arguments): string => ($atasan = $this->cari($arguments['atasan'] ?? null)) ? 'Tambah bawahan '.$atasan->nama_jabatan : 'Tambah jabatan paling atas')
            ->modalSubmitActionLabel('Tambah')
            ->fillForm(fn (array $arguments): array => ['parent_id' => $arguments['atasan'] ?? null, 'ranting_id' => $this->cari($arguments['atasan'] ?? null)?->ranting_id])
            ->authorize(fn (): bool => Gate::allows('create', Jabatan::class))
            ->action(function (array $data): void {
                if ($this->periode === null) {
                    return;
                }

                $jabatan = new Jabatan(['periode_id' => $this->periode, 'urutan' => (int) Jabatan::where('periode_id', $this->periode)->where('parent_id', $data['parent_id'] ?? null)->max('urutan') + 1]);
                $this->simpan($jabatan, $data, 'ditambahkan');
            });
    }

    public function ubahAction(): Action
    {
        return $this->formulir(Action::make('ubah'))
            ->record(fn (array $arguments): ?Jabatan => $this->cari($arguments['id'] ?? null))
            ->authorize(fn (?Jabatan $record): bool => $record !== null && Gate::allows('update', $record))
            ->modalHeading(fn (?Jabatan $record): string => $record->nama_jabatan ?? '')
            ->modalSubmitActionLabel('Simpan')
            ->fillForm(fn (?Jabatan $record): array => $record?->only(['user_id', 'nama_pemegang', 'nama_jabatan', 'parent_id', 'pendamping', 'ranting_id', 'wilayah_id', 'hak', 'boleh_beri']) ?? [])
            ->action(fn (Jabatan $record, array $data) => $this->simpan($record, $data, 'disimpan'))
            ->extraModalFooterActions(fn (Action $action): array => [
                Action::make('hapus')
                    ->label('Hapus jabatan')
                    ->color('danger')
                    ->visible(fn (): bool => $action->getRecord()?->pucuk === null)
                    ->requiresConfirmation()
                    ->modalHeading(fn (): string => 'Hapus '.$action->getRecord()?->nama_jabatan.'?')
                    ->modalDescription('Orangnya tetap menjadi anggota. Kalau ada bawahannya, mereka naik ke atasan di atasnya.')
                    ->modalSubmitActionLabel('Hapus')
                    ->cancelParentActions()
                    ->action(fn () => $this->hapus($action->getRecord())),
            ]);
    }

    /**
     * Letak semua kotak sesudah ada yang digeser. Hanya tampilan, jadi tidak
     * masuk riwayat perubahan dan tidak menyentuh hak akses.
     *
     * @param  array<int|string, mixed>  $letak
     */
    #[Renderless]
    public function simpanLetak(array $letak): void
    {
        abort_unless(Gate::allows('tata', Jabatan::class), 403);
        $semua = Jabatan::where('periode_id', $this->periode)->get(['id', 'parent_id'])->keyBy('id');
        $sah = collect($letak)
            ->filter(fn (mixed $k, int|string $id): bool => $semua->has($id) && is_array($k) && is_numeric($k['x'] ?? null) && is_numeric($k['y'] ?? null))
            ->map(fn (array $k): array => ['x' => (int) max(-20000, min(20000, $k['x'])), 'y' => (int) max(-20000, min(20000, $k['y']))]);

        DB::transaction(function () use ($sah, $semua): void {
            // Urutan di HP dan di tabel mengikuti letaknya dari kiri ke kanan.
            $sah->sortBy('x')->groupBy(fn (array $k, int $id): int => $semua[$id]->parent_id ?? 0, preserveKeys: true)
                ->each(function ($sejajar): void {
                    $urutan = 0;

                    foreach ($sejajar as $id => $k) {
                        Jabatan::whereKey($id)->toBase()->update(['pos_x' => $k['x'], 'pos_y' => $k['y'], 'urutan' => ++$urutan]);
                    }
                });
        });
    }

    /** Letaknya kembali dihitung otomatis. */
    public function rapikan(): void
    {
        abort_unless(Gate::allows('tata', Jabatan::class), 403);
        Jabatan::where('periode_id', $this->periode)->toBase()->update(['pos_x' => null, 'pos_y' => null]);
        $this->kabariBagan();
    }

    public function updatedPeriode(): void
    {
        $this->kabariBagan();
    }

    private function kabariBagan(): void
    {
        $this->dispatch('bagan-berubah', letak: (object) TataBagan::letak(Jabatan::pohon((int) $this->periode)));
    }

    /** Menyambungkan satu kotak ke atasan lain. */
    public function pindah(int $id, int $atasan): void
    {
        $jabatan = $this->cari($id);
        $tujuan = $this->cari($atasan);

        if ($jabatan === null || $tujuan === null || $jabatan->parent_id === $tujuan->id || $jabatan->is($tujuan)) {
            return;
        }

        $this->pastikanBoleh($jabatan);

        if ($jabatan->pucuk !== null) {
            $this->kabariBagan();
            Notification::make()->warning()->title("{$jabatan->nama_jabatan} jabatan pusat, tempatnya tetap")->send();

            return;
        }

        $jabatan->urutan = (int) $tujuan->children()->max('urutan') + 1;
        $this->simpan($jabatan, ['parent_id' => $tujuan->id], 'sekarang di bawah '.$tujuan->nama_jabatan);
    }

    /** Menukar tempat dengan kotak di sebelahnya. */
    public function geser(int $id, int $arah): void
    {
        $jabatan = $this->cari($id);

        if ($jabatan === null) {
            return;
        }

        $this->pastikanBoleh($jabatan);
        $sejajar = Jabatan::where('periode_id', $jabatan->periode_id)->where('parent_id', $jabatan->parent_id)->where('pendamping', $jabatan->pendamping)->orderBy('urutan')->orderBy('id')->pluck('id')->all();
        $dari = array_search($jabatan->id, $sejajar, true);
        $ke = $dari + ($arah < 0 ? -1 : 1);

        if (! isset($sejajar[$ke])) {
            return;
        }

        // Kalau letaknya sudah diatur orang, keduanya bertukar tempat di kanvas
        // beserta bawahannya. Kotak lain tidak disentuh.
        $letak = TataBagan::letak(Jabatan::pohon((int) $this->periode));
        $diatur = Jabatan::where('periode_id', $this->periode)->whereNotNull('pos_x')->exists();
        $jarak = $letak[$sejajar[$ke]]['x'] - $letak[$jabatan->id]['x'];
        $pindah = array_fill_keys(TataBagan::keturunan($letak, $jabatan->id), $jarak) + array_fill_keys(TataBagan::keturunan($letak, $sejajar[$ke]), -$jarak);

        [$sejajar[$dari], $sejajar[$ke]] = [$sejajar[$ke], $sejajar[$dari]];

        // Hanya urutan tampil, jadi tidak perlu memenuhi riwayat perubahan.
        DB::transaction(function () use ($sejajar, $letak, $diatur, $pindah): void {
            foreach ($sejajar as $i => $satu) {
                Jabatan::whereKey($satu)->toBase()->update(['urutan' => $i + 1]);
            }

            foreach ($diatur ? $letak : [] as $satu => $k) {
                Jabatan::whereKey($satu)->toBase()->update(['pos_x' => $k['x'] + ($pindah[$satu] ?? 0), 'pos_y' => $k['y']]);
            }
        });
        $this->kabariBagan();
    }

    private function formulir(Action $aksi): Action
    {
        return $aksi
            ->model(Jabatan::class)
            ->modalWidth(Width::Large)
            ->schema([
                Select::make('user_id')
                    ->label('Dipegang oleh')
                    ->options(fn (): array => User::whereRelation('member', 'status', 'aktif')->orderBy('nama')->pluck('nama', 'id')->all())
                    ->placeholder('Belum ada, atau belum punya akun')
                    ->helperText(fn (?Jabatan $record): ?string => $record?->pucuk === null ? null : 'Jabatan pusat memegang semua hak dan namanya tetap. Yang bisa diganti hanya orangnya, dengan persetujuan '.(Pucuk::penyetuju($record)->pluck('nama')->join(' dan ') ?: 'dua jabatan pusat lainnya').'.')
                    ->searchable()
                    ->live(),

                TextInput::make('nama_pemegang')
                    ->label('Nama, kalau belum punya akun')
                    ->visible(fn (callable $get, ?Jabatan $record): bool => blank($get('user_id')) && $record?->pucuk === null)
                    ->maxLength(150),

                TextInput::make('nama_jabatan')
                    ->label('Nama jabatan')
                    ->visible(fn (?Jabatan $record): bool => $record?->pucuk === null)
                    ->required()
                    ->maxLength(255),

                Select::make('parent_id')
                    ->label('Di bawah')
                    ->visible(fn (?Jabatan $record): bool => $record?->pucuk === null)
                    ->placeholder('Tidak ada, paling atas')
                    ->options(fn (?Jabatan $record): array => Jabatan::where('periode_id', $this->periode)
                        ->when($record?->exists, fn ($q) => $q->whereIn('id', $record->idCalonAtasan()))
                        ->orderBy('urutan')->pluck('nama_jabatan', 'id')->all())
                    ->searchable()
                    ->live(),

                JabatanForm::pendamping(),

                Select::make('ranting_id')
                    ->label('Ranting')
                    ->visible(fn (?Jabatan $record): bool => $record?->pucuk === null)
                    ->placeholder('Tidak terikat ranting')
                    ->options(fn (): array => Ranting::orderBy('nama')->pluck('nama', 'id')->all()),

                ...JabatanForm::hak(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function simpan(Jabatan $jabatan, array $data, string $hasil): void
    {
        [$alasan, $kabar] = JabatanForm::simpan($jabatan, $data);

        if ($kabar !== null) {
            Notification::make()->info()->title($kabar)->persistent()->send();
        }

        if ($alasan !== null) {
            $this->kabariBagan();
            Notification::make()->danger()->title('Tidak jadi disimpan')->body($alasan)->persistent()->send();

            return;
        }

        $this->kabariBagan();

        // Untuk jabatan pusat, kabarnya sudah disampaikan lewat usulannya.
        if ($jabatan->pucuk !== null) {
            return;
        }

        Notification::make()->success()->title("{$jabatan->nama_jabatan} {$hasil}")->send();
    }

    private function hapus(?Jabatan $jabatan): void
    {
        abort_unless($jabatan !== null && Gate::allows('delete', $jabatan), 403);

        DB::transaction(function () use ($jabatan): void {
            $jabatan->children()->get()->each(fn (Jabatan $anak) => $anak->update(['parent_id' => $jabatan->parent_id]));
            $jabatan->delete();
        });

        $this->kabariBagan();
        Notification::make()->success()->title("{$jabatan->nama_jabatan} dihapus")->send();
    }

    private function pastikanBoleh(Jabatan $jabatan): void
    {
        abort_unless(Gate::allows('update', $jabatan), 403);
    }

    /** Hanya jabatan di masa kepengurusan yang sedang dibuka. */
    private function cari(mixed $id): ?Jabatan
    {
        return $id === null ? null : Jabatan::where('periode_id', $this->periode)->find((int) $id);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'semuaPeriode' => PeriodeKepengurusan::orderByDesc('aktif')->orderByDesc('tahun_mulai')->get(),
            'bagan' => $bagan = $this->periode === null ? collect() : Jabatan::pohon((int) $this->periode),
            'letak' => TataBagan::letak($bagan),
            'usulan' => UsulanJabatan::menunggu()->with('calon')->get()->keyBy('jabatan_id'),
        ];
    }
}
