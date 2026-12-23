<?php

namespace App\Models;

use App\Exceptions\KasException;
use App\Models\Concerns\MencatatAudit;
use Database\Factories\MutasiKasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * BR-28: uang masuk dan keluar kantong di luar pembayaran tagihan.
 *
 * Catatan yang keliru dibatalkan dengan alasan, tidak disunting: angka yang
 * pernah dilaporkan ke pengurus tidak boleh berubah diam-diam.
 */
#[Fillable(['jenis', 'kategori', 'nominal', 'tanggal', 'keterangan', 'bukti_path', 'dicatat_oleh', 'diketahui_oleh'])]
class MutasiKas extends Model
{
    /** @use HasFactory<MutasiKasFactory> */
    use HasFactory, MencatatAudit, SoftDeletes;

    protected $table = 'mutasi_kas';

    /** @var array<string, string> */
    public const LABEL_KATEGORI = [
        'saldo_awal' => 'Saldo awal',
        'setoran_tunai' => 'Setoran uang tunai',
        'donasi' => 'Donasi',
        'pengeluaran' => 'Pengeluaran',
        'biaya_bank' => 'Biaya bank',
        'pencairan_qris' => 'Pencairan QRIS Midtrans',
        'potongan_qris' => 'Potongan QRIS Midtrans',
        'koreksi' => 'Koreksi',
    ];

    /**
     * Arah uang tiap kategori. `koreksi` tidak ada di sini karena bisa dua arah.
     *
     * @var array<string, string>
     */
    public const ARAH = [
        'saldo_awal' => 'masuk',
        'setoran_tunai' => 'masuk',
        'donasi' => 'masuk',
        'pengeluaran' => 'keluar',
        'biaya_bank' => 'keluar',
        'pencairan_qris' => 'masuk',
        'potongan_qris' => 'keluar',
    ];

    /**
     * Hanya memindahkan uang yang sudah tercatat sebagai iuran, dari tangan
     * Sekben atau dari Midtrans ke kantong. Bukan pemasukan baru.
     *
     * @var array<int, string>
     */
    public const PINDAHAN = ['setoran_tunai', 'pencairan_qris'];

    /**
     * @return array<int, string>
     */
    public function kolomDiaudit(): array
    {
        return ['jenis', 'kategori', 'nominal', 'tanggal', 'keterangan', 'diketahui_oleh'];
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
        return ['nominal' => 'integer', 'tanggal' => 'date'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $mutasi): void {
            $mutasi->jenis = self::ARAH[$mutasi->kategori] ?? $mutasi->jenis;

            if ($mutasi->nominal < 1) {
                throw KasException::catatanBukuKas('Nominalnya harus lebih dari nol.');
            }

            // AD Pasal 22.
            if ($mutasi->kategori === 'pengeluaran' && $mutasi->diketahui_oleh === null) {
                throw KasException::catatanBukuKas('Pengeluaran wajib diketahui Ketua Perguruan atau Guru Besar (AD Pasal 22).');
            }

            if ($mutasi->kategori === 'saldo_awal' && self::where('kategori', 'saldo_awal')->exists()) {
                throw KasException::catatanBukuKas('Saldo awal sudah ada. Pakai kategori Koreksi kalau angkanya perlu dibetulkan.');
            }
        });
    }

    public function batalkan(string $alasan): void
    {
        if (trim($alasan) === '') {
            throw KasException::alasanKosong();
        }

        $this->denganAlasan(trim($alasan))->delete();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh')->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function yangMengetahui(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diketahui_oleh')->withTrashed();
    }
}
