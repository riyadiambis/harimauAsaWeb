<?php

namespace App\Models;

use App\Exceptions\HapusIndukException;
use App\Exceptions\PeriodeKasTerkunciException;
use App\Models\Concerns\MencatatAudit;
use Database\Factories\PeriodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

/**
 * Periode kas bulanan. Bukan `periode_kepengurusan` (fitur 02) — yang itu masa
 * bakti pengurus, yang ini bulan penagihan.
 */
#[Fillable([
    'bulan',
    'tahun',
    'nominal_dasar',
    'tingkat_wajib',
    'kena_denda',
    'tanggal_buka',
    'tanggal_tutup',
    'status',
])]
class Period extends Model
{
    /** @use HasFactory<PeriodFactory> */
    use HasFactory, MencatatAudit;

    /**
     * C-15: pembuatan periode dan perubahan statusnya dicatat. Pelakunya null
     * bila datang dari job.
     *
     * @return array<int, string>
     */
    public function kolomDiaudit(): array
    {
        return ['bulan', 'tahun', 'nominal_dasar', 'status'];
    }

    /**
     * @return array<int, string>
     */
    public function peristiwaDiaudit(): array
    {
        return ['created', 'updated', 'deleted'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'tahun' => 'integer',
            'nominal_dasar' => 'integer',
            'tingkat_wajib' => 'array',
            'kena_denda' => 'boolean',
            'tanggal_buka' => 'date',
            'tanggal_tutup' => 'date',
        ];
    }

    protected static function booted(): void
    {
        // BR-30 dan BR-31: aturannya disalin saat periode lahir, dengan alasan
        // yang sama seperti nominal_dasar (C-3). Pengaturan yang berubah bulan
        // depan tidak boleh mengubah siapa yang ditagih atau didenda bulan ini.
        static::creating(function (self $periode): void {
            $periode->tingkat_wajib ??= Setting::nilai('tingkat_wajib_iuran');

            if (! array_key_exists('kena_denda', $periode->getAttributes())) {
                $periode->kena_denda = (bool) Setting::nilai('denda_aktif');
            }
        });

        // C-11: nominal_dasar hanya boleh berubah selama periode masih draft.
        //
        // Dipasang sebagai event model dan bukan hanya disembunyikan di panel:
        // tombol yang hilang tidak menahan Tinker, seeder, maupun panel
        // berikutnya. Yang dibaca status LAMA, jadi menyunting nominal periode
        // draft yang di saat yang sama ditandai aktif tetap boleh.
        static::updating(function (self $periode): void {
            if (! $periode->isDirty('nominal_dasar')) {
                return;
            }

            $status = $periode->getOriginal('status');

            if ($status !== 'draft') {
                throw PeriodeKasTerkunciException::nominalDasarSetelahTerbit($periode->label(), $status);
            }
        });

        static::deleting(function (self $periode): void {
            $penolakan = $periode->alasanTidakBisaDihapus();

            if ($penolakan !== null) {
                throw $penolakan;
            }
        });
    }

    /**
     * Alasan periode ini tidak bisa dihapus, atau null kalau boleh.
     *
     * Dipakai dua kali: pagar `deleting` melemparnya, tombol hapus di panel
     * membaca kalimatnya untuk notifikasi. Satu sumber, jadi Tinker dan panel
     * tidak pernah menjelaskan penolakan yang sama dengan kata berbeda.
     */
    public function alasanTidakBisaDihapus(): ?RuntimeException
    {
        // Foreign key restrictOnDelete sudah menolak, tapi galatnya
        // SQLSTATE[23000] yang tidak bisa dibaca pengurus.
        //
        // withTrashed() disengaja: tagihan yang di-soft-delete masih jadi baris
        // di database, jadi foreign key tetap menahannya. Tanpa ini pagar model
        // meloloskannya dan pengurus tetap kena galat SQL.
        $jumlah = $this->invoices()->withTrashed()->count();

        if ($jumlah > 0) {
            return HapusIndukException::periodeKasMasihPunyaTagihan($this->label(), $jumlah);
        }

        // C-11: draft "masih boleh disunting dan dihapus", aktif "tidak boleh
        // dihapus". Periode aktif yang kebetulan belum punya tagihan — tidak ada
        // Warga yang layak bulan itu — tetap tidak boleh dihapus.
        if ($this->status !== 'draft') {
            return PeriodeKasTerkunciException::hapusSetelahTerbit($this->label(), $this->status);
        }

        return null;
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function label(): string
    {
        return self::NAMA_BULAN[$this->bulan].' '.$this->tahun;
    }

    public function labelStatus(): string
    {
        return self::LABEL_STATUS[$this->status] ?? $this->status;
    }

    /**
     * C-11: nominal dasar terkunci begitu periode tidak lagi draft.
     */
    public function nominalDasarTerkunci(): bool
    {
        return $this->status !== 'draft';
    }

    /**
     * C-11. Dipakai badge tabel dan pilihan penyaring, supaya keduanya tidak
     * pernah berbeda pendapat soal kata yang dipakai.
     *
     * @var array<string, string>
     */
    public const LABEL_STATUS = [
        'draft' => 'Draft',
        'aktif' => 'Aktif',
        'ditutup' => 'Ditutup',
    ];

    /** @var array<int, string> */
    public const NAMA_BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
}
