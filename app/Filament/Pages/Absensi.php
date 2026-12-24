<?php

namespace App\Filament\Pages;

use App\Models\Kehadiran;
use App\Models\Latihan;
use App\Models\Member;
use App\Models\Ranting;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Throwable;
use UnitEnum;

/**
 * BR-42: menandai siapa yang hadir latihan, satu ranting satu hari.
 *
 * Dipakai di tempat latihan lewat HP, jadi semuanya di satu layar.
 */
class Absensi extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Latihan';

    protected static ?int $navigationSort = 0;

    protected static ?string $slug = 'absensi';

    protected static ?string $title = 'Absensi latihan';

    protected static ?string $navigationLabel = 'Absensi';

    protected string $view = 'filament.absensi';

    #[Url]
    public int|string $ranting = 0;

    #[Url]
    public string $tanggal = '';

    public string $catatan = '';

    /** @var array<int|string, string> */
    public array $status = [];

    #[Locked]
    public bool $sudahAda = false;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        // Pelatih tanpa ranting tetap boleh membuka, supaya tahu apa yang kurang.
        return (bool) ($user?->is_guru_besar || $user?->is_sekben || $user?->is_pelatih);
    }

    public function mount(): void
    {
        $this->ranting = $this->ranting ?: (auth()->user()->member?->ranting_id ?? array_key_first($this->daftarRanting()) ?? 0);
        $this->muat();
    }

    public function updatedRanting(): void
    {
        $this->muat();
    }

    public function updatedTanggal(): void
    {
        $this->muat();
    }

    public function buka(int $id): void
    {
        $latihan = $this->latihan($id);
        $this->ranting = $latihan->ranting_id;
        $this->tanggal = $latihan->tanggal->toDateString();
        $this->muat();
    }

    public function semuaHadir(): void
    {
        $this->status = $this->anggota()->mapWithKeys(fn (Member $m): array => [$m->id => 'hadir'])->all();
    }

    public function simpan(): void
    {
        abort_unless(static::canAccess(), 403);
        $this->rapikan();
        $this->validate(['catatan' => ['nullable', 'string', 'max:200']]);

        // Hanya anggota ranting itu dan pilihan yang dikenal, apa pun yang dikirim browser.
        $baris = $this->anggota()
            ->filter(fn (Member $m): bool => array_key_exists($this->status[$m->id] ?? '', Kehadiran::LABEL))
            ->map(fn (Member $m): array => ['member_id' => $m->id, 'status' => $this->status[$m->id]]);

        if ($baris->isEmpty()) {
            Notification::make()->warning()->title('Belum ada yang ditandai')->send();

            return;
        }

        DB::transaction(function () use ($baris): void {
            $latihan = Latihan::firstOrNew(['ranting_id' => $this->ranting, 'tanggal' => $this->tanggal]);
            $latihan->dicatat_oleh ??= auth()->id();
            $latihan->fill(['catatan' => trim($this->catatan) ?: null])->save();

            Kehadiran::upsert(
                $baris->map(fn (array $b): array => [...$b, 'latihan_id' => $latihan->id])->values()->all(),
                ['latihan_id', 'member_id'],
                ['status'],
            );
        });

        $this->sudahAda = true;
        Notification::make()->success()->title('Absensi disimpan')->body($baris->where('status', 'hadir')->count().' dari '.$baris->count().' orang hadir.')->send();
    }

    public function hapus(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        $this->latihan($id)->delete();
        $this->muat();
        Notification::make()->success()->title('Absensi dihapus')->send();
    }

    /**
     * @return array<int, string>
     */
    private function daftarRanting(): array
    {
        $boleh = auth()->user()->rantingAbsensi();

        return Ranting::when($boleh !== null, fn ($q) => $q->whereIn('id', $boleh))->orderBy('nama')->pluck('nama', 'id')->all();
    }

    private function latihan(int $id): Latihan
    {
        return Latihan::whereIn('ranting_id', array_keys($this->daftarRanting()))->findOrFail($id);
    }

    /** Nilainya bisa diketik di alamat, jadi dipaksa ke yang masuk akal. */
    private function rapikan(): void
    {
        $this->ranting = (int) $this->ranting;

        // Pelatih hanya sampai rantingnya sendiri, apa pun yang diketik di alamat.
        if (! array_key_exists($this->ranting, $this->daftarRanting())) {
            $this->ranting = array_key_first($this->daftarRanting()) ?? 0;
        }

        try {
            $hari = CarbonImmutable::createFromFormat('!Y-m-d', $this->tanggal);
        } catch (Throwable) {
            $hari = null;
        }

        $this->tanggal = ($hari === null || $hari->isFuture() || $hari->year < 2020 ? today() : $hari)->toDateString();
    }

    private function muat(): void
    {
        $this->rapikan();
        $latihan = Latihan::with('kehadiran')->where('ranting_id', $this->ranting)->whereDate('tanggal', $this->tanggal)->first();
        $this->sudahAda = $latihan !== null;
        $this->catatan = $latihan->catatan ?? '';
        $this->status = $latihan?->kehadiran->pluck('status', 'member_id')->all() ?? [];
    }

    /**
     * Yang aktif di ranting itu, ditambah yang sudah tercatat hari itu walau
     * sekarang pindah atau berhenti.
     *
     * @return Collection<int, Member>
     */
    private function anggota(): Collection
    {
        return Member::query()
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('members.ranting_id', $this->ranting)->where('members.status', 'aktif'))
                ->orWhereIn('members.id', Kehadiran::whereHas('latihan', fn ($q) => $q->where('ranting_id', $this->ranting)->whereDate('tanggal', $this->tanggal))->select('member_id')))
            ->join('users', 'users.id', '=', 'members.user_id')
            ->orderBy('users.nama')
            ->select('members.*')
            ->with('user')
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'daftarRanting' => $this->daftarRanting(),
            'anggota' => $this->anggota(),
            'terakhir' => Latihan::where('ranting_id', $this->ranting)->latest('tanggal')->limit(8)
                ->withCount(['kehadiran', 'kehadiran as hadir_count' => fn ($q) => $q->where('status', 'hadir')])->get(),
        ];
    }
}
