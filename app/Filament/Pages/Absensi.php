<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\SatuMenu;
use App\Models\AuditLog;
use App\Models\Kehadiran;
use App\Models\Latihan;
use App\Models\Member;
use App\Models\Ranting;
use App\Support\CatatHadir;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Throwable;

/**
 * BR-42: menandai siapa yang hadir latihan, satu ranting satu hari.
 *
 * Dipakai di tempat latihan lewat HP, jadi semuanya di satu layar.
 */
class Absensi extends Page
{
    use SatuMenu;

    protected static ?string $slug = 'absensi';

    protected static ?string $title = 'Absensi latihan';

    protected string $view = 'filament.absensi';

    #[Url]
    public int|string $ranting = 0;

    #[Url]
    public string $tanggal = '';

    public string $catatan = '';

    /** Wajib untuk absensi yang sudah terkunci. */
    public string $alasan = '';

    /** @var array<int|string, string> */
    public array $status = [];

    #[Locked]
    public bool $sudahAda = false;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        // Pelatih tanpa ranting tetap boleh membuka, supaya tahu apa yang kurang.
        return (bool) ($user?->is_guru_besar || $user?->punya('absensi'));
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
        $this->validate(['catatan' => ['nullable', 'string', 'max:200'], 'alasan' => ['nullable', 'string', 'max:300']]);

        if (! $this->bolehUbah($this->tanggal)) {
            return;
        }

        // Hanya anggota ranting itu dan pilihan yang dikenal, apa pun yang dikirim browser.
        $orang = $this->anggota()->filter(fn (Member $m): bool => array_key_exists($this->status[$m->id] ?? '', Kehadiran::LABEL))->keyBy('id');

        if ($orang->isEmpty()) {
            Notification::make()->warning()->title('Belum ada yang ditandai')->send();

            return;
        }

        DB::transaction(function () use ($orang): void {
            $alasan = trim($this->alasan) ?: null;
            $latihan = Latihan::firstOrNew(['ranting_id' => $this->ranting, 'tanggal' => $this->tanggal]);
            $latihan->dicatat_oleh ??= auth()->id();
            $latihan->fill(['catatan' => trim($this->catatan) ?: null])->denganAlasan($alasan)->save();

            $lama = $latihan->kehadiran()->lockForUpdate()->get()->keyBy('member_id');
            $berubah = $orang->filter(fn (Member $m): bool => $lama->get($m->id)?->status !== $this->status[$m->id]);

            // Yang tidak berubah dibiarkan, supaya hasil pindaiannya tidak tertimpa.
            foreach ($berubah as $m) {
                Kehadiran::updateOrCreate(['latihan_id' => $latihan->id, 'member_id' => $m->id], [
                    'status' => $this->status[$m->id], ...CatatHadir::jejak(auth()->user(), 'manual'), ...CatatHadir::selesai($lama->get($m->id)),
                ]);
            }

            $diganti = $berubah->filter(fn (Member $m): bool => $lama->has($m->id));

            if ($diganti->isNotEmpty()) {
                CatatHadir::catatUbah($latihan, $diganti->mapWithKeys(fn (Member $m): array => [$m->user->nama => $lama->get($m->id)->status])->all(),
                    $diganti->mapWithKeys(fn (Member $m): array => [$m->user->nama => $this->status[$m->id]])->all(), $alasan);
            }
        });

        $this->sudahAda = true;
        $this->alasan = '';
        $hadir = $orang->filter(fn (Member $m): bool => $this->status[$m->id] === 'hadir')->count();
        Notification::make()->success()->title('Absensi disimpan')->body("{$hadir} dari {$orang->count()} orang hadir.")->send();
    }

    public function hapus(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        $latihan = $this->latihan($id);

        if (! $this->bolehUbah($latihan->tanggal->toDateString())) {
            return;
        }

        $alasan = trim($this->alasan) ?: null;
        $isi = $latihan->kehadiran()->with('member.user')->get()->mapWithKeys(fn (Kehadiran $k): array => [$k->member->user->nama => $k->status])->all();

        if ($isi !== []) {
            CatatHadir::catatUbah($latihan, $isi, null, $alasan);
        }

        $latihan->denganAlasan($alasan)->delete();
        $this->alasan = '';
        $this->muat();
        Notification::make()->success()->title('Absensi dihapus')->send();
    }

    /** Bantahannya sudah dilihat, dan catatannya memang benar. */
    public function tutupKeberatan(int $member): void
    {
        abort_unless(static::canAccess(), 403);
        $this->rapikan();
        $catatan = Kehadiran::with('member.user')->where('member_id', $member)->whereNotNull('keberatan')->whereNull('keberatan_selesai')
            ->whereHas('latihan', fn ($q) => $q->where('ranting_id', $this->ranting)->whereDate('tanggal', $this->tanggal))->firstOrFail();
        $catatan->update(['keberatan_selesai' => now()]);
        AuditLog::catat('keberatan_ditutup', Latihan::class, $catatan->latihan_id, null, [$catatan->member->user->nama => $catatan->status], $catatan->keberatan);
        Notification::make()->success()->title('Catatan dinyatakan benar')->send();
    }

    private function pusat(): bool
    {
        return auth()->user()->rantingAbsensi() === null;
    }

    /** BR-68: yang sudah lewat seminggu hanya diubah pengurus pusat, dan alasannya ikut tercatat. */
    private function bolehUbah(string $tanggal): bool
    {
        if (! Latihan::tanggalTerkunci($tanggal)) {
            return true;
        }

        $tolak = match (true) {
            ! $this->pusat() => 'Absensi yang lewat '.Latihan::HARI_KUNCI.' hari hanya bisa diubah pengurus pusat.',
            mb_strlen(trim($this->alasan)) < 5 => 'Tulis dulu alasannya di kolom Alasan perubahan.',
            default => null,
        };

        if ($tolak !== null) {
            Notification::make()->danger()->title('Absensi ini sudah terkunci')->body($tolak)->send();
        }

        return $tolak === null;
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
            'rincian' => Kehadiran::with('pencatat')->whereHas('latihan', fn ($q) => $q->where('ranting_id', $this->ranting)->whereDate('tanggal', $this->tanggal))->get()->keyBy('member_id'),
            'terkunci' => Latihan::tanggalTerkunci($this->tanggal),
            'pusat' => $this->pusat(),
            'terakhir' => Latihan::where('ranting_id', $this->ranting)->latest('tanggal')->limit(8)
                ->withCount(['kehadiran', 'kehadiran as hadir_count' => fn ($q) => $q->where('status', 'hadir')])->get(),
        ];
    }
}
