<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\SatuMenu;
use App\Models\Kehadiran;
use App\Models\Latihan;
use App\Models\Member;
use App\Models\Ranting;
use App\Support\CatatHadir;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

/** BR-66: kamera pelatih memindai QR satu per satu, dan yang terbaca langsung hadir. */
class PindaiHadir extends Page
{
    use SatuMenu;

    protected static ?string $slug = 'pindai';

    protected static ?string $title = 'Pindai hadir';

    protected string $view = 'filament.pindai';

    #[Url]
    public int|string $ranting = 0;

    public static function canAccess(): bool
    {
        return Absensi::canAccess();
    }

    public function mount(): void
    {
        $this->ranting = $this->ranting ?: (auth()->user()->member?->ranting_id ?? 0);
        $this->rapikan();
    }

    public function updatedRanting(): void
    {
        $this->rapikan();
    }

    /**
     * Dipanggil kamera tiap ada QR baru.
     *
     * @return array{hasil: string, nama: string, ket: string}
     */
    public function catat(string $isi): array
    {
        $ranting = $this->sah();
        $terbaca = CatatHadir::baca($isi);

        if (is_string($terbaca)) {
            return ['hasil' => 'gagal', 'nama' => $terbaca, 'ket' => ''];
        }

        [$member, $cara] = $terbaca;
        $baru = CatatHadir::hadir(auth()->user(), $member, $ranting, $cara);
        $tamu = $member->ranting_id === $ranting ? '' : ($member->ranting === null ? 'Belum punya ranting' : "Tamu dari {$member->ranting->nama}");

        return ['hasil' => $baru ? 'baru' : 'sudah', 'nama' => $member->user->nama, 'ket' => $baru ? $tamu : 'Sudah tercatat tadi'];
    }

    /** Untuk yang tidak membawa HP: ketuk namanya. */
    public function tandai(int $id): void
    {
        $ranting = $this->sah();
        CatatHadir::hadir(auth()->user(), Member::where('status', 'aktif')->where('ranting_id', $ranting)->findOrFail($id), $ranting, 'manual');
    }

    public function batalkan(int $id): void
    {
        CatatHadir::batalkan($id, $this->sah());
    }

    /** Ranting yang dikirim browser diperiksa lagi tiap kali dipakai. */
    private function sah(): int
    {
        abort_unless(static::canAccess() && CatatHadir::boleh(auth()->user(), (int) $this->ranting), 403);

        return (int) $this->ranting;
    }

    private function rapikan(): void
    {
        $this->ranting = (int) $this->ranting;

        if (! array_key_exists($this->ranting, $this->daftarRanting())) {
            $this->ranting = array_key_first($this->daftarRanting()) ?? 0;
        }
    }

    /** @return array<int, string> */
    private function daftarRanting(): array
    {
        $boleh = auth()->user()->rantingAbsensi();

        return Ranting::when($boleh !== null, fn ($q) => $q->whereIn('id', $boleh))->orderBy('nama')->pluck('nama', 'id')->all();
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $latihan = Latihan::where('ranting_id', (int) $this->ranting)->whereDate('tanggal', today())->first();
        $catatan = $latihan?->kehadiran()->orderByDesc('id')->get() ?? collect();
        $status = $catatan->pluck('status', 'member_id');
        $idHadir = $catatan->where('status', 'hadir')->pluck('member_id');
        $orang = Member::with(['user', 'ranting'])
            ->where(fn ($q) => $q->where(fn ($q) => $q->where('ranting_id', (int) $this->ranting)->where('status', 'aktif'))->orWhereIn('id', $idHadir))
            ->get()->keyBy('id');

        return [
            'daftarRanting' => $this->daftarRanting(),
            'cara' => $catatan->pluck('cara', 'member_id'),
            'hadir' => $idHadir->map(fn (int $id): ?Member => $orang->get($id))->filter()->values(),
            'belum' => $orang->except($idHadir->all())->sortBy('user.nama')->values()
                ->map(fn (Member $m): array => ['orang' => $m, 'catatan' => Kehadiran::LABEL[$status->get($m->id)] ?? null]),
        ];
    }
}
