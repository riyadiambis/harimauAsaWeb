<?php

namespace App\Support;

use App\Filament\Pages\Pedoman as HalamanPedoman;
use App\Filament\Pages\Pengaturan;
use App\Filament\Pages\Persetujuan;
use App\Filament\Resources\Jabatan\JabatanResource;
use App\Filament\Resources\KategoriMateri\KategoriMateriResource;
use App\Filament\Resources\Materi\MateriResource;
use App\Filament\Resources\Periode\PeriodeResource;
use App\Filament\Resources\PeriodKas\PeriodKasResource;
use App\Filament\Resources\Rantings\RantingResource;
use App\Filament\Resources\RiwayatGuruBesar\RiwayatGuruBesarResource;
use App\Filament\Resources\RiwayatPerubahan\RiwayatPerubahanResource;
use App\Filament\Resources\Tagihan\TagihanResource;
use App\Filament\Resources\Wilayahs\WilayahResource;
use Filament\Pages\Page;

/**
 * BR-58: halaman yang sejenis berbagi satu menu dan berpindah lewat tab di
 * atasnya, supaya menu kirinya pendek.
 */
class MenuPanel
{
    /** Yang pertama menjadi menunya. @var list<array<class-string, string>> */
    private const TAB = [
        [JabatanResource::class => 'Susunan', Persetujuan::class => 'Jabatan pusat', PeriodeResource::class => 'Masa jabatan', RiwayatGuruBesarResource::class => 'Riwayat Guru Besar'],
        [RantingResource::class => 'Ranting', WilayahResource::class => 'Cabang'],
        [MateriResource::class => 'Video jurus', HalamanPedoman::class => 'Pedoman latihan', KategoriMateriResource::class => 'Kategori'],
        [TagihanResource::class => 'Tagihan', PeriodKasResource::class => 'Bulan iuran'],
        [Pengaturan::class => 'Pengaturan', RiwayatPerubahanResource::class => 'Riwayat perubahan'],
    ];

    /**
     * Tab sekelompok yang boleh dibuka pengguna ini.
     *
     * @param  class-string  $kelas
     * @return array<class-string, string>
     */
    public static function kelompok(string $kelas): array
    {
        $tab = collect(self::TAB)->first(fn (array $t): bool => isset($t[$kelas])) ?? [];

        return array_filter($tab, fn (string $k): bool => $k::canAccess(), ARRAY_FILTER_USE_KEY);
    }

    /** @param  class-string  $kelas */
    public static function pola(string $kelas): string
    {
        return is_subclass_of($kelas, Page::class) ? $kelas::getRouteName() : $kelas::getRouteBaseName().'.*';
    }

    /**
     * Tab untuk halaman yang sedang dibuka. Kosong kalau tidak ada teman setabnya.
     *
     * @return list<array{tulisan: string, alamat: string, aktif: bool, jumlah: ?string}>
     */
    public static function tab(): array
    {
        foreach (self::TAB as $t) {
            $kini = collect(array_keys($t))->first(fn (string $k): bool => request()->routeIs(self::pola($k)));

            if ($kini === null) {
                continue;
            }

            $boleh = self::kelompok($kini);

            return count($boleh) < 2 ? [] : array_values(array_map(fn (string $k, string $tulisan): array => [
                'tulisan' => $tulisan,
                'alamat' => $k::getUrl(),
                'aktif' => $k === $kini,
                'jumlah' => $k === Persetujuan::class ? Persetujuan::getNavigationBadge() : null,
            ], array_keys($boleh), $boleh));
        }

        return [];
    }
}
