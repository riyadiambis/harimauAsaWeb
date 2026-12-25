<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\SatuMenu;
use App\Models\Member;
use App\Support\Pengesahan;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

/** BR-60: satu tempat untuk memaraf Kartu Tanda Warga. Yang menekan hanya Guru Besar. */
class PengesahanWarga extends Page
{
    use SatuMenu;

    protected static ?string $slug = 'pengesahan';

    protected static ?string $title = 'Pengesahan Warga';

    protected string $view = 'filament.pengesahan';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->can('sahkan', Member::class) || $user->can('ubahStatus', Member::class));
    }

    /** Angka di menu hanya untuk yang bisa mengerjakannya. */
    public static function jumlahMenunggu(): ?string
    {
        $jumlah = auth()->user()?->can('sahkan', Member::class) ? Pengesahan::menunggu()->count() : 0;

        return $jumlah > 0 ? (string) $jumlah : null;
    }

    public function sahkanAction(): Action
    {
        return Action::make('sahkan')
            ->label('Sahkan')
            ->authorize(fn (array $arguments): bool => auth()->user()->can('sahkan', $this->cari($arguments)))
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments): string => "Sahkan {$this->cari($arguments)->user->nama}?")
            ->modalDescription(function (array $arguments): string {
                $m = $this->cari($arguments);

                return "{$m->kedudukan()}, NIW {$m->no_warga}, disahkan {$m->tanggal_naik_warga->translatedFormat('j F Y')}. Namamu menjadi paraf di QR kartunya.";
            })
            ->modalSubmitActionLabel('Sahkan')
            ->action(function (array $arguments): void {
                $m = $this->cari($arguments);

                Pengesahan::sahkan($m, auth()->user())
                    ? Notification::make()->success()->title("{$m->user->nama} disahkan")->send()
                    : Notification::make()->warning()->title("{$m->user->nama} sudah disahkan sebelumnya")->send();
            });
    }

    public function sahkanSemuaAction(): Action
    {
        return Action::make('sahkanSemua')
            ->label(fn (): string => 'Sahkan semua ('.Pengesahan::menunggu()->count().')')
            ->authorize(fn (): bool => auth()->user()->can('sahkan', Member::class))
            ->requiresConfirmation()
            ->modalHeading('Sahkan semuanya?')
            ->modalDescription('Periksa dulu datanya. Namamu menjadi paraf di QR kartu mereka.')
            ->modalContent(fn (): View => view('filament.daftar-pengesahan', ['warga' => Pengesahan::menunggu()]))
            ->modalSubmitActionLabel('Sahkan semua')
            ->action(function (): void {
                $jumlah = Pengesahan::menunggu()->filter(fn (Member $m): bool => Pengesahan::sahkan($m, auth()->user()))->count();

                Notification::make()->success()->title("{$jumlah} Warga disahkan")->send();
            });
    }

    /** @param  array<string, mixed>  $arguments */
    private function cari(array $arguments): Member
    {
        return Member::with('user')->findOrFail($arguments['id'] ?? 0);
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        /** @var Collection<string, Collection<int, Member>> $warga */
        $warga = Member::with(['user', 'ranting'])->where('status', 'aktif')->where('tingkat_keanggotaan', 'warga')->get()
            ->sortBy('user.nama')
            ->groupBy(fn (Member $m): string => match (true) {
                Pengesahan::sah($m) => 'sah',
                Pengesahan::siap($m) => 'menunggu',
                default => 'kurang',
            });

        return [
            'menunggu' => $warga->get('menunggu', collect()),
            'kurang' => $warga->get('kurang', collect()),
            'sah' => $warga->get('sah', collect())->sortByDesc('disahkan_pada'),
            'boleh' => auth()->user()->can('sahkan', Member::class),
        ];
    }
}
