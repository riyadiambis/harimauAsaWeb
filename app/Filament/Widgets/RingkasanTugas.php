<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Anggota\AnggotaResource;
use App\Filament\Resources\BukuKas\BukuKasResource;
use App\Filament\Resources\Tagihan\TagihanResource;
use App\Filament\Resources\Verifikasi\VerifikasiResource;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\MutasiKas;
use App\Models\Payment;
use App\Models\User;
use App\Support\Kas\BukuKas;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Isi dasbor panel. Tiap angka hanya muncul untuk yang berhak membukanya, jadi
 * Admin, Guru Besar, dan Sekben melihat dasbor yang berbeda.
 */
class RingkasanTugas extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $user = auth()->user();
        $rupiah = fn (int $n): string => ($n < 0 ? '-' : '').'Rp'.number_format(abs($n), 0, ',', '.');
        $stats = [];

        if ($user->can('viewAny', Payment::class)) {
            $jumlah = Payment::where('status', 'menunggu')->count();
            $stats[] = Stat::make('Bukti perlu diperiksa', $jumlah)
                ->description($jumlah > 0 ? 'Buka antrean' : 'Semua sudah diperiksa')
                ->color($jumlah > 0 ? 'warning' : 'success')
                ->url(VerifikasiResource::getUrl());
        }

        if ($user->can('ubahStatus', Member::class)) {
            $jumlah = Member::where('status', 'pending')->count();
            $stats[] = Stat::make('Pendaftar menunggu', $jumlah)
                ->description($jumlah > 0 ? 'Setujui atau tolak' : 'Tidak ada yang menunggu')
                ->color($jumlah > 0 ? 'warning' : 'success')
                ->url(AnggotaResource::getUrl('index', ['filters' => ['status' => ['value' => 'pending']]]));
        }

        if ($user->can('viewAny', MutasiKas::class)) {
            $stats[] = Stat::make('Saldo kas menurut catatan', $rupiah(app(BukuKas::class)->saldoSeharusnya()))
                ->description('Buka buku kas')
                ->url(BukuKasResource::getUrl());
        }

        if ($user->can('viewAny', Invoice::class)) {
            $stats[] = Stat::make('Iuran belum dibayar', $rupiah(app(BukuKas::class)->belumTertagih()))
                ->description(Invoice::where('status', 'pending')->distinct()->count('user_id').' orang')
                ->url(TagihanResource::getUrl('index', ['filters' => ['status' => ['value' => 'pending']]]));
        }

        $stats[] = Stat::make('Anggota aktif', Member::where('status', 'aktif')->count())
            ->description(Member::where('status', 'aktif')->where('tingkat_keanggotaan', 'warga')->count().' di antaranya Warga')
            ->url(AnggotaResource::getUrl());

        if ($user->can('viewAny', AuditLog::class)) {
            $stats[] = Stat::make('Pemegang hak akses', User::query()
                ->where(fn ($query) => $query->where('is_editor', true)->orWhere('is_guru_besar', true)->orWhere('is_sekben', true)->orWhere('is_admin', true))
                ->count())
                ->description('Editor, Guru Besar, Sekben, dan Admin');
        }

        if ($user->dua_langkah_sejak === null) {
            $stats[] = Stat::make('Pengaman akunmu', 'Kata sandi saja')
                ->description('Pasang kode dua langkah, 1 menit')
                ->color('warning')
                ->url(route('dua-langkah'));
        }

        return $stats;
    }
}
