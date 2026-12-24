<?php

namespace App\Filament\Pages;

use App\Exceptions\PucukException;
use App\Filament\Concerns\SatuMenu;
use App\Filament\Resources\Jabatan\Schemas\JabatanForm;
use App\Models\Jabatan;
use App\Models\User;
use App\Models\UsulanJabatan;
use App\Support\Pucuk;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** BR-55: usulan pergantian Guru Besar, Ketua Perguruan, dan Admin. */
class Persetujuan extends Page
{
    use SatuMenu;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Struktur';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'jabatan-pusat';

    protected static ?string $title = 'Jabatan pusat';

    protected static ?string $navigationLabel = 'Jabatan pusat';

    protected string $view = 'filament.persetujuan';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user?->pucuk() ?? false;
    }

    public static function getNavigationBadge(): ?string
    {
        return ($jumlah = Pucuk::menungguSuara(auth()->user())->count()) > 0 ? (string) $jumlah : null;
    }

    public function usulkanAction(): Action
    {
        return Action::make('usulkan')
            ->label(fn (array $arguments): string => $this->kotak($arguments)->user_id === null ? 'Tautkan akunnya' : 'Usulkan pengganti')
            ->color(fn (array $arguments): string => $this->kotak($arguments)->user_id === null ? 'primary' : 'gray')
            ->modalHeading(fn (array $arguments): string => $this->kotak($arguments)->nama_jabatan)
            ->modalDescription(fn (array $arguments): string => ($kotak = $this->kotak($arguments))->user_id === null && $kotak->nama_pemegang !== null
                ? "Pilih akun {$kotak->nama_pemegang} untuk menyambungkannya langsung. Memilih orang lain berarti mengusulkan pengganti."
                : 'Berganti sesudah disetujui '.(Pucuk::penyetuju($kotak)->pluck('nama')->join(' dan ') ?: 'dua jabatan pusat lainnya').'.')
            ->modalSubmitActionLabel('Kirim')
            ->fillForm(fn (array $arguments): array => ['user_id' => ($kotak = $this->kotak($arguments))->user_id === null ? User::where('nama', $kotak->nama_pemegang)->value('id') : null])
            ->schema(fn (array $arguments): array => [
                Select::make('user_id')
                    ->label('Orangnya')
                    ->options(User::whereRelation('member', 'status', 'aktif')->whereNotIn('id', Pucuk::kotak()->pluck('user_id')->filter())->orderBy('nama')->pluck('nama', 'id'))
                    ->searchable()
                    ->required(),
                Toggle::make('serah_terima')
                    ->label('Serah terima '.Pucuk::HARI_SERAH.' hari')
                    ->helperText('Pemegang lama masih bisa membuka menunya selama itu.')
                    ->visible($this->kotak($arguments)->user_id !== null),
            ])
            ->action(function (array $arguments, array $data): void {
                [$alasan, $kabar] = JabatanForm::simpan($this->kotak($arguments), $data);
                $alasan === null
                    ? Notification::make()->success()->title($kabar ?? 'Tidak ada yang berubah')->persistent()->send()
                    : Notification::make()->danger()->title('Tidak bisa')->body($alasan)->persistent()->send();
            });
    }

    /** @param  array<string, mixed>  $arguments */
    private function kotak(array $arguments): Jabatan
    {
        return Pucuk::kotak()->get($arguments['pucuk'] ?? '') ?? abort(404);
    }

    public function setujuiAction(): Action
    {
        return Action::make('setujui')
            ->label('Setujui')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments): string => 'Setujui '.$this->cari($arguments)->calon->nama.'?')
            ->modalDescription(function (array $arguments): string {
                $usulan = $this->cari($arguments);

                return Pucuk::belumSetuju($usulan)->count() <= 1 && Pucuk::penyetuju($usulan->jabatan)->count() >= Pucuk::SUARA_MINIMAL
                    ? "Suaramu yang terakhir. Sesudah ini {$usulan->jabatan->nama_jabatan} langsung berganti."
                    : 'Masih menunggu satu suara lagi sesudah ini.';
            })
            ->modalSubmitActionLabel('Ya, setujui')
            ->action(fn (array $arguments) => $this->jalankan(fn () => Pucuk::putuskan(auth()->user(), $this->cari($arguments), true), 'Suaramu tercatat'));
    }

    public function tolakAction(): Action
    {
        return Action::make('tolak')
            ->label('Tolak')
            ->color('gray')
            ->modalHeading(fn (array $arguments): string => 'Tolak '.$this->cari($arguments)->calon->nama.'?')
            ->modalDescription('Satu penolakan cukup untuk menghentikan usulan ini.')
            ->modalSubmitActionLabel('Tolak')
            ->schema([Textarea::make('alasan')->label('Alasan')->required()->maxLength(500)->rows(3)])
            ->action(fn (array $arguments, array $data) => $this->jalankan(fn () => Pucuk::putuskan(auth()->user(), $this->cari($arguments), false, $data['alasan']), 'Usulan ditolak'));
    }

    public function batalkanAction(): Action
    {
        return Action::make('batalkan')
            ->label('Batalkan usulan')
            ->color('gray')
            ->requiresConfirmation()
            ->action(fn (array $arguments) => $this->jalankan(fn () => Pucuk::batalkan(auth()->user(), $this->cari($arguments)), 'Usulan dibatalkan'));
    }

    private function jalankan(callable $kerja, string $berhasil): void
    {
        try {
            $kerja();
            Notification::make()->success()->title($berhasil)->send();
        } catch (PucukException $e) {
            Notification::make()->danger()->title('Tidak bisa')->body($e->getMessage())->send();
        }
    }

    /** @param  array<string, mixed>  $arguments */
    private function cari(array $arguments): UsulanJabatan
    {
        return UsulanJabatan::with(['jabatan.user.member', 'calon'])->findOrFail($arguments['id'] ?? 0);
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $kotak = Pucuk::kotak();
        $usulan = UsulanJabatan::with(['jabatan.user.member', 'calon', 'pengusul'])->latest('id')->limit(20)->get();

        return [
            'pucuk' => collect(Pucuk::NAMA)->map(fn (string $nama, string $kunci): array => [
                'nama' => $nama,
                'kotak' => $kotak->get($kunci),
                'halangan' => Pucuk::halangan($kotak->get($kunci)?->user),
            ]),
            'menunggu' => $usulan->filter(fn (UsulanJabatan $u): bool => $u->keadaan() === 'menunggu')
                ->map(fn (UsulanJabatan $u): array => ['usulan' => $u, 'penyetuju' => Pucuk::penyetuju($u->jabatan)]),
            'selesai' => $usulan->reject(fn (UsulanJabatan $u): bool => $u->keadaan() === 'menunggu'),
        ];
    }

    /** Pesan siap kirim untuk yang belum memberi suara. */
    public static function tautanKabari(?string $nomor, UsulanJabatan $usulan): ?string
    {
        if (blank($nomor)) {
            return null;
        }

        $pesan = "Mohon ditinjau: usulan {$usulan->jabatan->nama_jabatan} Harimau Asa untuk {$usulan->calon->nama}. Buka ".self::getUrl().' sebelum '.$usulan->berlaku_sampai->translatedFormat('j F').'.';

        return 'https://wa.me/'.preg_replace('/^(\+?62|0)/', '62', $nomor).'?text='.rawurlencode($pesan);
    }
}
