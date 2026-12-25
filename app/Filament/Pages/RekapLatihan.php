<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\SatuMenu;
use App\Models\Kehadiran;
use App\Models\Latihan;
use App\Models\Member;
use App\Models\Ranting;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

/**
 * BR-67: kehadiran satu ranting dalam satu bulan. Hanya untuk dilihat, belum
 * ada akibat apa pun dari angkanya sampai pengurus memutuskan aturannya.
 */
class RekapLatihan extends Page
{
    use SatuMenu;

    protected static ?string $slug = 'rekap-latihan';

    protected static ?string $title = 'Rekap latihan';

    protected string $view = 'filament.rekap-latihan';

    #[Url]
    public int|string $ranting = 0;

    #[Url]
    public string $bulan = '';

    public static function canAccess(): bool
    {
        return Absensi::canAccess();
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $boleh = auth()->user()->rantingAbsensi();
        $daftar = Ranting::when($boleh !== null, fn ($q) => $q->whereIn('id', $boleh))->orderBy('nama')->pluck('nama', 'id')->all();

        // Nilainya bisa diketik di alamat, jadi dipaksa ke yang boleh dilihat.
        $punyaku = (int) $this->ranting ?: (auth()->user()->member?->ranting_id ?? 0);
        $this->ranting = array_key_exists($punyaku, $daftar) ? $punyaku : (array_key_first($daftar) ?? 0);

        $pilihan = collect(range(0, 11))->mapWithKeys(function (int $i): array {
            $b = CarbonImmutable::today()->startOfMonth()->subMonths($i);

            return [$b->format('Y-m') => $b->translatedFormat('F Y')];
        })->all();
        $this->bulan = array_key_exists($this->bulan, $pilihan) ? $this->bulan : array_key_first($pilihan);
        $awal = CarbonImmutable::createFromFormat('!Y-m', $this->bulan);

        $latihan = Latihan::with('kehadiran')->where('ranting_id', $this->ranting)
            ->whereBetween('tanggal', [$awal->toDateString(), $awal->endOfMonth()->toDateString()])->orderBy('tanggal')->get();
        $catatan = $latihan->flatMap->kehadiran->groupBy('member_id');

        $orang = Member::with('user')
            ->where(fn ($q) => $q->where(fn ($q) => $q->where('ranting_id', $this->ranting)->where('status', 'aktif'))->orWhereIn('id', $catatan->keys()))
            ->get()->sortBy('user.nama')
            ->map(function (Member $m) use ($catatan, $latihan): array {
                $punya = $catatan->get($m->id, collect());
                $hitung = $punya->countBy('status');
                $cara = $punya->where('status', 'hadir')->countBy('cara');
                // Latihan sebelum ia bergabung tidak dihitung, kecuali ia memang datang.
                $jumlah = max($hitung->sum(), $m->ranting_id === $this->ranting
                    ? $latihan->filter(fn (Latihan $l): bool => $m->tanggal_gabung === null || $l->tanggal->gte($m->tanggal_gabung))->count() : 0);

                return ['nama' => $m->user->nama, 'tamu' => $m->ranting_id !== $this->ranting, 'jumlah' => $jumlah,
                    'hadir' => $hitung->get('hadir', 0), 'izin' => $hitung->get('izin', 0),
                    'asal' => implode(', ', array_filter([
                        ($n = $cara->get('manual', 0)) > 0 ? "{$n} ditandai manual" : null,
                        ($n = $cara->get('kartu', 0)) > 0 ? "{$n} dari kartu cetakan" : null,
                        ($n = $punya->filter->dibantah()->count()) > 0 ? "{$n} dibantah" : null,
                    ])),
                    'persen' => $jumlah === 0 ? null : (int) round($hitung->get('hadir', 0) / $jumlah * 100)];
            })->values();

        return ['daftarRanting' => $daftar, 'pilihanBulan' => $pilihan, 'latihan' => $latihan, 'orang' => $orang];
    }
}
