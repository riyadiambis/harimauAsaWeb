<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * C-3: dibaca hanya saat periode dibuat, untuk disalin ke
 * `periods.nominal_dasar`. Perhitungan dan laporan tidak pernah membacanya
 * langsung.
 */
#[Fillable(['setting_key', 'value'])]
class Setting extends Model
{
    protected $primaryKey = 'setting_key';

    public $incrementing = false;

    protected $keyType = 'string';

    /** Tabelnya sengaja tanpa created_at. */
    public const CREATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    /**
     * Isi awal tiap pengaturan, dipakai selama barisnya belum ada di database.
     *
     * Denda sengaja MATI (BR-31): ia belum disahkan musyawarah pengurus.
     *
     * @var array<string, mixed>
     */
    public const BAWAAN = [
        'nominal_iuran' => 5000,
        'tanggal_buka' => 1,
        'tanggal_tutup' => 5,
        'tingkat_wajib_iuran' => ['warga'],
        // Bulan pertama yang ditagih otomatis, misalnya 2027-01. Kosong berarti
        // langsung. Tombol Terbitkan di panel tetap jalan, karena ditekan orang.
        'tagihan_mulai' => null,
        'denda_aktif' => false,
        'denda_nominal' => 1000,
        'denda_batas' => 3,
        'kode_berlaku_jam' => 3,
        'kontak_pengurus' => null,
        'nama_kantong' => null,
        'nomor_kantong' => null,
        'qris_path' => null,
        // Diputuskan Riyadi 23 Desember 2026. Isinya nama dan sabuk saja (BR-22),
        // dan Admin bisa mematikannya kapan saja.
        'daftar_anggota_publik' => true,
        // Menunggu rapat pengurus. Sekben dan Guru Besar tetap bisa melihatnya.
        'laporan_untuk_anggota' => false,
        // Syarat pendaftaran Midtrans: harganya terlihat tanpa masuk.
        'biaya_publik' => true,
    ];

    /**
     * Nama tampilan, dipakai formulir pengaturan dan riwayat perubahan.
     *
     * @var array<string, string>
     */
    public const LABEL = [
        'nominal_iuran' => 'Iuran per bulan',
        'tanggal_buka' => 'Tanggal mulai bayar',
        'tanggal_tutup' => 'Tanggal terakhir bebas denda',
        'tingkat_wajib_iuran' => 'Yang wajib iuran',
        'tagihan_mulai' => 'Kas mulai ditagih',
        'denda_aktif' => 'Denda menyala',
        'denda_nominal' => 'Denda per bulan telat',
        'denda_batas' => 'Paling banyak denda per tagihan',
        'kode_berlaku_jam' => 'Masa berlaku kode bayar (jam)',
        'kontak_pengurus' => 'WhatsApp pengurus',
        'nama_kantong' => 'Nama pemilik kantong',
        'nomor_kantong' => 'Nomor kantong',
        'qris_path' => 'Gambar QRIS',
        'daftar_anggota_publik' => 'Nama anggota tampil untuk umum',
        'laporan_untuk_anggota' => 'Laporan kas terbuka untuk anggota',
        'biaya_publik' => 'Iuran dan biaya tampil untuk umum',
        'pedoman_latihan' => 'Pedoman latihan',
    ];

    /** BR-47: sudah masuk bulan kas mulai ditagih? */
    public static function sudahMulaiMenagih(): bool
    {
        return now()->format('Y-m') >= (string) self::nilai('tagihan_mulai');
    }

    /** Sudahkah Warga punya tujuan transfer? Tanpa ini kode bayar tidak berguna. */
    public static function kantongSiap(): bool
    {
        return self::nilai('qris_path') !== null || self::nilai('nomor_kantong') !== null;
    }

    /** Tautan WhatsApp pengurus, atau null kalau nomornya belum diisi. */
    public static function tautanPengurus(string $pesan): ?string
    {
        $nomor = preg_replace('/\D/', '', (string) self::nilai('kontak_pengurus'));

        return $nomor === '' ? null : 'https://wa.me/'.preg_replace('/^0/', '62', $nomor).'?text='.rawurlencode($pesan);
    }

    /** Nilai pengaturan, atau isi awalnya kalau belum pernah disimpan. */
    public static function nilai(string $kunci): mixed
    {
        return static::ambil($kunci, self::BAWAAN[$kunci] ?? null);
    }

    /**
     * Menyimpan beberapa pengaturan sekaligus. Hanya yang benar-benar berubah
     * yang ditulis, dan perubahannya masuk riwayat (BR-17).
     *
     * @param  array<string, mixed>  $baru
     */
    public static function simpan(array $baru): int
    {
        $sebelum = [];
        $sesudah = [];

        foreach (array_intersect_key($baru, self::BAWAAN) as $kunci => $nilai) {
            $lama = self::nilai($kunci);

            if ($lama === $nilai) {
                continue;
            }

            $sebelum[$kunci] = $lama;
            $sesudah[$kunci] = $nilai;
        }

        if ($sesudah === []) {
            return 0;
        }

        DB::transaction(function () use ($sebelum, $sesudah): void {
            foreach ($sesudah as $kunci => $nilai) {
                // Kolom `value` tidak boleh null, jadi "kosong" berarti tanpa baris.
                $nilai === null
                    ? static::where('setting_key', $kunci)->delete()
                    : static::updateOrCreate(['setting_key' => $kunci], ['value' => $nilai]);
            }

            AuditLog::catat('pengaturan', self::class, 0, $sebelum, $sesudah);
        });

        return count($sesudah);
    }

    public static function ambil(string $kunci, mixed $bawaan = null): mixed
    {
        return static::find($kunci)?->value ?? $bawaan;
    }
}
