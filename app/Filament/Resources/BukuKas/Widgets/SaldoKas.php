<?php

namespace App\Filament\Resources\BukuKas\Widgets;

use App\Support\Kas\BukuKas;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SaldoKas extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $buku = app(BukuKas::class);
        $rupiah = fn (int $n): string => ($n < 0 ? '-' : '').'Rp'.number_format(abs($n), 0, ',', '.');
        $terakhir = $buku->pencocokanTerakhir();
        $selisih = $terakhir?->after['selisih'] ?? null;

        return [
            Stat::make('Saldo yang seharusnya ada', $rupiah($buku->saldoSeharusnya()))
                ->description('Isi kantong menurut transfer dan catatan di bawah'),
            Stat::make('Uang tunai belum disetor', $rupiah($buku->tunaiDiTangan()))
                ->description('Sudah diterima, belum masuk kantong'),
            ...($buku->pernahQris() ? [
                Stat::make('Uang QRIS belum cair', $rupiah($buku->qrisBelumCair()))
                    ->description('Sudah dibayar anggota, masih di Midtrans'),
            ] : []),
            Stat::make('Pencocokan terakhir', match (true) {
                $selisih === null => 'Belum pernah',
                $selisih === 0 => 'Cocok',
                default => 'Selisih '.$rupiah($selisih),
            })
                ->description($terakhir?->created_at->translatedFormat('j F Y, H:i') ?? 'Cocokkan minimal sebulan sekali')
                ->color($selisih === null || $selisih === 0 ? 'success' : 'danger'),
        ];
    }
}
