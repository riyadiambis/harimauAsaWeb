<?php

namespace App\Filament\Pages;

use App\Exceptions\PucukException;
use App\Models\UsulanJabatan;
use App\Support\Pucuk;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** BR-55: usulan pergantian Guru Besar, Ketua Perguruan, dan Admin. */
class Persetujuan extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHandThumbUp;

    protected static string|UnitEnum|null $navigationGroup = 'Struktur';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'persetujuan';

    protected static ?string $title = 'Persetujuan jabatan';

    protected static ?string $navigationLabel = 'Persetujuan';

    protected string $view = 'filament.persetujuan';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->is_admin || $user->is_guru_besar || Pucuk::dipegang($user) !== null);
    }

    public static function getNavigationBadge(): ?string
    {
        return ($jumlah = Pucuk::menungguSuara(auth()->user())->count()) > 0 ? (string) $jumlah : null;
    }

    public function setujuiAction(): Action
    {
        return Action::make('setujui')
            ->label('Setujui')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments): string => 'Setujui '.$this->cari($arguments)->calon->nama.'?')
            ->modalDescription(function (array $arguments): string {
                $usulan = $this->cari($arguments);

                return Pucuk::belumSetuju($usulan)->count() <= 1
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
                'orang' => $kotak->get($kunci)?->pemegang(),
                'keadaan' => match (true) {
                    $kotak->get($kunci)?->pemegang() === null => 'Belum ada orangnya',
                    $kotak->get($kunci)->user === null => 'Belum ditautkan ke akun',
                    ! Pucuk::siap($kotak->get($kunci)->user) => 'Belum pernah masuk',
                    default => 'Bisa memberi suara',
                },
                'siap' => Pucuk::siap($kotak->get($kunci)?->user),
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
