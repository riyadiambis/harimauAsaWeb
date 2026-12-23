<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Support\Kas\Laporan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Fitur 12: laporan triwulan dan daftar yang belum membayar.
 *
 * Yang boleh membuka sama dengan yang boleh membaca tagihan: Sekben yang
 * menyusun, Guru Besar yang menerima (AD Pasal 23).
 */
class LaporanKas extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Kas';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'laporan';

    protected static ?string $title = 'Laporan kas';

    protected static ?string $navigationLabel = 'Laporan';

    protected string $view = 'filament.laporan-kas';

    #[Url]
    public int|string $tahun = 0;

    #[Url]
    public int|string $triwulan = 0;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', Invoice::class) ?? false;
    }

    public function mount(): void
    {
        $this->rapikan();
    }

    /** Nilainya bisa diketik di alamat, jadi dipaksa ke pilihan yang ada. */
    public function rapikan(): void
    {
        $this->tahun = (int) $this->tahun;
        $this->triwulan = (int) $this->triwulan;

        if (! array_key_exists($this->tahun, Laporan::tahunAda())) {
            $this->tahun = now()->year;
        }

        if ($this->triwulan < 1 || $this->triwulan > 4) {
            $this->triwulan = now()->quarter;
        }
    }

    public function updated(): void
    {
        $this->rapikan();
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('unduh')
                ->label('Unduh untuk Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->url(fn (): string => route('laporan.unduh', ['tahun' => $this->tahun, 'triwulan' => $this->triwulan])),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $laporan = new Laporan((int) $this->tahun, (int) $this->triwulan);

        return [
            'laporan' => $laporan,
            'arus' => $laporan->arus(),
            'tagihan' => $laporan->tagihan()->concat($laporan->kumpulan()),
            'penunggak' => Laporan::penunggak(),
            'pencocokan' => AuditLog::where('aksi', 'cocokkan_saldo')->with('actor')->latest('id')->limit(5)->get(),
            'tahunAda' => Laporan::tahunAda(),
            // Nomor HP hanya untuk yang bertugas menagih.
            'bolehMenagih' => (bool) auth()->user()->is_sekben,
        ];
    }

    /** Tautan WhatsApp berisi pesan siap kirim. Sekben yang menekan kirimnya. */
    public static function tautanTagih(array $orang): ?string
    {
        $nomor = preg_replace('/\D/', '', (string) $orang['no_hp']);

        if ($nomor === '') {
            return null;
        }

        $pesan = "Halo {$orang['nama']}, ini dari pengurus Harimau Asa. Masih ada yang belum dibayar: {$orang['untuk']}, total Rp"
            .number_format($orang['total'], 0, ',', '.').'. Bayarnya lewat '.route('dasbor').'. Terima kasih.';

        return 'https://wa.me/'.preg_replace('/^0/', '62', $nomor).'?text='.rawurlencode($pesan);
    }
}
