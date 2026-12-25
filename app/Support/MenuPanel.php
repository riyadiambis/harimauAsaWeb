<?php

namespace App\Support;

use App\Filament\Pages\Absensi;
use App\Filament\Pages\LaporanKas;
use App\Filament\Pages\Pedoman as HalamanPedoman;
use App\Filament\Pages\Pengaturan;
use App\Filament\Pages\PengesahanWarga;
use App\Filament\Pages\Persetujuan;
use App\Filament\Pages\PindaiHadir;
use App\Filament\Pages\RekapLatihan;
use App\Filament\Resources\Anggota\AnggotaResource;
use App\Filament\Resources\BukuKas\BukuKasResource;
use App\Filament\Resources\Galeri\GaleriResource;
use App\Filament\Resources\Jabatan\JabatanResource;
use App\Filament\Resources\KategoriMateri\KategoriMateriResource;
use App\Filament\Resources\Kumpulan\KumpulanResource;
use App\Filament\Resources\Materi\MateriResource;
use App\Filament\Resources\Periode\PeriodeResource;
use App\Filament\Resources\PeriodKas\PeriodKasResource;
use App\Filament\Resources\Rantings\RantingResource;
use App\Filament\Resources\RiwayatGuruBesar\RiwayatGuruBesarResource;
use App\Filament\Resources\RiwayatPerubahan\RiwayatPerubahanResource;
use App\Filament\Resources\Tagihan\TagihanResource;
use App\Filament\Resources\Tulisan\TulisanResource;
use App\Filament\Resources\Verifikasi\VerifikasiResource;
use App\Filament\Resources\Wilayahs\WilayahResource;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * BR-58: semua halaman pengelola dikumpulkan ke beberapa menu saja. Halaman yang
 * semenu berpindah lewat tab. Di HP yang jarang dipakai masuk ke "Lainnya", di
 * laptop semuanya berjajar.
 */
class MenuPanel
{
    /** Tab pertama yang boleh dibuka orangnya menjadi pintu menunya. */
    private const MENU = [
        ['Anggota', Heroicon::OutlinedUsers,
            [AnggotaResource::class => 'Daftar anggota', PengesahanWarga::class => 'Pengesahan'],
            []],
        ['Pindai hadir', Heroicon::OutlinedQrCode,
            [PindaiHadir::class => 'Pindai hadir'],
            []],
        ['Kas', Heroicon::OutlinedBanknotes,
            [TagihanResource::class => 'Tagihan', VerifikasiResource::class => 'Bukti transfer', BukuKasResource::class => 'Buku kas', LaporanKas::class => 'Laporan'],
            [KumpulanResource::class => 'Kumpulan dana', PeriodKasResource::class => 'Bulan iuran']],
        ['Latihan', Heroicon::OutlinedClipboardDocumentCheck,
            [Absensi::class => 'Absensi', RekapLatihan::class => 'Rekap', MateriResource::class => 'Video jurus', HalamanPedoman::class => 'Pedoman'],
            [KategoriMateriResource::class => 'Kategori video']],
        ['Kabar', Heroicon::OutlinedNewspaper,
            [TulisanResource::class => 'Kabar', GaleriResource::class => 'Galeri'],
            []],
        ['Perguruan', Heroicon::OutlinedBuildingLibrary,
            [JabatanResource::class => 'Pengurus', RantingResource::class => 'Ranting', Persetujuan::class => 'Jabatan pusat'],
            [WilayahResource::class => 'Cabang', PeriodeResource::class => 'Masa jabatan', RiwayatGuruBesarResource::class => 'Riwayat Guru Besar']],
        ['Pengaturan', Heroicon::OutlinedCog6Tooth,
            [Pengaturan::class => 'Pengaturan', RiwayatPerubahanResource::class => 'Riwayat perubahan'],
            []],
    ];

    /** Yang angkanya ikut tampil di menu, karena menunggu tindakan. */
    private const MENUNGGU = [VerifikasiResource::class, Persetujuan::class, PengesahanWarga::class];

    /**
     * Halaman semenu yang boleh dibuka pengguna ini.
     *
     * @param  class-string  $kelas
     * @return array<class-string, string>
     */
    public static function kelompok(string $kelas): array
    {
        [, , $utama, $lain] = self::menu($kelas);

        return array_filter([...$utama, ...$lain], fn (string $k): bool => $k::canAccess(), ARRAY_FILTER_USE_KEY);
    }

    /** @param  class-string  $kelas */
    public static function tulisan(string $kelas): string
    {
        $boleh = self::kelompok($kelas);

        return count($boleh) === 1 && $kelas !== AnggotaResource::class ? reset($boleh) : self::menu($kelas)[0];
    }

    /** @param  class-string  $kelas */
    public static function ikon(string $kelas): Heroicon
    {
        return self::menu($kelas)[1];
    }

    /** @param  class-string  $kelas */
    public static function urutan(string $kelas): int
    {
        return array_search(self::menu($kelas), self::MENU, true) + 1;
    }

    /** @param  class-string  $kelas */
    public static function jumlah(string $kelas): ?string
    {
        $jumlah = array_sum(array_map(fn (string $k): int => (int) $k::jumlahMenunggu(), array_intersect(array_keys(self::kelompok($kelas)), self::MENUNGGU)));

        return $jumlah > 0 ? (string) $jumlah : null;
    }

    /**
     * @param  class-string  $kelas
     * @return array{0: string, 1: Heroicon, 2: array<class-string, string>, 3: array<class-string, string>}
     */
    private static function menu(string $kelas): array
    {
        return collect(self::MENU)->firstOrFail(fn (array $m): bool => isset($m[2][$kelas]) || isset($m[3][$kelas]));
    }

    /** @param  class-string  $kelas */
    public static function pola(string $kelas): string
    {
        return is_subclass_of($kelas, Page::class) ? $kelas::getRouteName() : $kelas::getRouteBaseName().'.*';
    }

    /**
     * Tab untuk halaman yang sedang dibuka. Kosong kalau tidak ada teman semenunya.
     *
     * @return array{utama: list<array<string, mixed>>, lain: list<array<string, mixed>>}|null
     */
    public static function tab(): ?array
    {
        foreach (self::MENU as [, , $utama, $lain]) {
            $kini = collect(array_keys([...$utama, ...$lain]))->first(fn (string $k): bool => request()->routeIs(self::pola($k)));

            if ($kini === null) {
                continue;
            }

            $boleh = self::kelompok($kini);
            $susun = fn (array $tab): array => collect(array_intersect_key($tab, $boleh))->map(fn (string $tulisan, string $k): array => [
                'tulisan' => $tulisan,
                'alamat' => $k::getUrl(),
                'aktif' => $k === $kini,
                'jumlah' => in_array($k, self::MENUNGGU, true) ? $k::jumlahMenunggu() : null,
            ])->values()->all();

            return count($boleh) < 2 ? null : ['utama' => $susun($utama), 'lain' => $susun($lain)];
        }

        return null;
    }
}
