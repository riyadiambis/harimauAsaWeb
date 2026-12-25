<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Jabatan;
use App\Models\Kumpulan;
use App\Models\Latihan;
use App\Models\Member;
use App\Models\MutasiKas;
use App\Models\Payment;
use App\Models\Period;
use App\Models\PeriodeKepengurusan;
use App\Models\Ranting;
use App\Models\RiwayatGuruBesar;
use App\Models\Setting;
use App\Models\User;
use App\Models\UsulanJabatan;
use App\Models\Wilayah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Menerjemahkan satu baris audit ke kalimat yang bisa dibaca Admin.
 */
class UraianAudit
{
    /** @var array<class-string, string> */
    public const SUBJEK = [
        Member::class => 'Anggota',
        User::class => 'Akun',
        Payment::class => 'Pembayaran',
        Invoice::class => 'Tagihan',
        InvoiceItem::class => 'Denda',
        Period::class => 'Periode kas',
        MutasiKas::class => 'Buku kas',
        Kumpulan::class => 'Kumpulan',
        Setting::class => 'Pengaturan',
        Jabatan::class => 'Jabatan',
        UsulanJabatan::class => 'Usulan jabatan',
        PeriodeKepengurusan::class => 'Periode kepengurusan',
        Ranting::class => 'Ranting',
        Latihan::class => 'Absensi latihan',
        Wilayah::class => 'Wilayah',
        RiwayatGuruBesar::class => 'Riwayat Guru Besar',
    ];

    /** @var array<string, string> */
    public const AKSI = [
        'dibuat' => 'Dibuat',
        'diubah' => 'Diubah',
        'dihapus' => 'Dihapus',
        'pengaturan' => 'Diubah',
        'disahkan' => 'Kartu disahkan',
        'cocokkan_saldo' => 'Saldo dicocokkan',
        'hadir_diubah' => 'Kehadiran diubah',
        'hadir_dihapus' => 'Kehadiran dihapus',
        'keberatan_ditutup' => 'Keberatan ditutup',
    ];

    /** @var array<string, string> */
    private const KOLOM = [
        'is_pelatih' => 'Hak Pelatih',
        'hak' => 'Hak akses',
        'hak_dari_jabatan' => 'Hak akses dari jabatan',
        'boleh_beri' => 'Hak yang boleh diberikan',
        'serah_user_id' => 'Serah terima dari',
        'serah_sampai' => 'Serah terima sampai',
        'wilayah_id' => 'Cabang',
        'jabatan_id' => 'Jabatan',
        'pendamping' => 'Pendamping atasan',
        'is_editor' => 'Hak Editor',
        'is_guru_besar' => 'Hak Guru Besar',
        'is_sekben' => 'Hak Sekben Umum',
        'is_admin' => 'Hak Admin',
        'harus_ganti_sandi' => 'Wajib ganti sandi',
        'dua_langkah_sejak' => 'Kode dua langkah menyala sejak',
        'google_sejak' => 'Akun Google tertaut sejak',
        'no_warga' => 'Nomor warga',
        'tingkatan' => 'Sabuk',
        'dihapuskan' => 'Dibebaskan',
        'alasan_penghapusan' => 'Alasan',
        'invoice_id' => 'Nomor tagihan',
        'user_id' => 'Orangnya',
        'period_id' => 'Nomor periode',
        'kumpulan_id' => 'Nomor kumpulan',
        'ranting_id' => 'Ranting',
    ];

    /** @var array<string, array<string, string>> */
    private const NILAI = [
        'tingkatan' => Member::LABEL_TINGKATAN,
        'tingkat_keanggotaan' => Member::LABEL_TINGKAT_KEANGGOTAAN,
        'metode' => Payment::LABEL_METODE,
        'kategori' => MutasiKas::LABEL_KATEGORI,
    ];

    /** Kolom nomor yang ditulis dengan namanya, supaya tidak perlu menebak. @var array<string, array{0: class-string<Model>, 1: string}> */
    private const RUJUKAN = [
        'ranting_id' => [Ranting::class, 'nama'],
        'wilayah_id' => [Wilayah::class, 'nama'],
        'jabatan_id' => [Jabatan::class, 'nama_jabatan'],
        'user_id' => [User::class, 'nama'],
        'serah_user_id' => [User::class, 'nama'],
    ];

    /** Siapa atau apa yang diubah, dengan namanya kalau masih ada. */
    public static function subjek(AuditLog $log): string
    {
        $jenis = self::SUBJEK[$log->subject_type] ?? class_basename($log->subject_type);
        $subjek = $log->subject_id > 0 ? self::muat($log) : null;

        $nama = match (true) {
            $subjek instanceof User => $subjek->nama,
            $subjek instanceof Member, $subjek instanceof Invoice => $subjek->user?->nama,
            $subjek instanceof Payment, $subjek instanceof InvoiceItem => $subjek->invoice?->user?->nama,
            $subjek instanceof Period => $subjek->label(),
            $subjek instanceof MutasiKas => $subjek->keterangan,
            $subjek instanceof Latihan => $subjek->tanggal->translatedFormat('j F Y'),
            $subjek instanceof Jabatan => $subjek->nama_jabatan,
            $subjek instanceof UsulanJabatan => $subjek->jabatan?->nama_jabatan,
            $subjek !== null => $subjek->getAttribute('nama'),
            default => null,
        };

        return $nama === null ? $jenis : "{$jenis}: {$nama}";
    }

    /**
     * @return array<int, array{kolom: string, sebelum: string, sesudah: string}>
     */
    public static function rincian(AuditLog $log): array
    {
        $kunci = array_unique([...array_keys($log->before ?? []), ...array_keys($log->after ?? [])]);

        return array_values(array_map(fn (string $kolom): array => [
            'kolom' => self::kolom($log, $kolom),
            'sebelum' => self::nilai($kolom, $log->before[$kolom] ?? null),
            'sesudah' => self::nilai($kolom, $log->after[$kolom] ?? null),
        ], $kunci));
    }

    public static function ringkas(AuditLog $log): string
    {
        return collect(self::rincian($log))
            ->map(fn (array $r): string => $log->before === null
                ? "{$r['kolom']}: {$r['sesudah']}"
                : "{$r['kolom']}: {$r['sebelum']} menjadi {$r['sesudah']}")
            ->implode('. ');
    }

    private static function kolom(AuditLog $log, string $kolom): string
    {
        return $log->subject_type === Setting::class
            ? (Setting::LABEL[$kolom] ?? $kolom)
            : (self::KOLOM[$kolom] ?? ucfirst(str_replace('_', ' ', $kolom)));
    }

    private static function nilai(string $kolom, mixed $nilai): string
    {
        // Bendera tersimpan sebagai 0 dan 1 di baris yang ditulis Eloquent.
        if (str_starts_with($kolom, 'is_') || in_array($kolom, ['harus_ganti_sandi', 'dihapuskan', 'denda_aktif', 'laporan_untuk_anggota', 'biaya_publik', 'daftar_anggota_publik', 'aktif'], true)) {
            return $nilai ? 'ya' : 'tidak';
        }

        return match (true) {
            $nilai === null, $nilai === '' => 'kosong',
            is_numeric($nilai) && preg_match('/^(nominal|saldo|selisih|denda_nominal)/', $kolom) === 1 => ($nilai < 0 ? '-' : '').'Rp'.number_format(abs((int) $nilai), 0, ',', '.'),
            isset(self::RUJUKAN[$kolom]) => self::RUJUKAN[$kolom][0]::query()->withoutGlobalScopes()->whereKey($nilai)->value(self::RUJUKAN[$kolom][1]) ?? "nomor {$nilai}, sudah dihapus",
            is_string($nilai) && preg_match('/^\d{4}-\d\d-\d\d(T[\d:.]+Z)?$/', $nilai) === 1 => Carbon::parse($nilai)->timezone(config('app.timezone'))->translatedFormat('j F Y'),
            is_string($nilai) && str_ends_with($nilai, ' 00:00:00') => Carbon::parse($nilai)->translatedFormat('j F Y'),
            is_array($nilai) => implode(', ', array_map(fn (mixed $isi): string => Hak::label((string) $isi), $nilai)) ?: 'kosong',
            default => self::NILAI[$kolom][$nilai] ?? str_replace('_', ' ', (string) $nilai),
        };
    }

    private static function muat(AuditLog $log): ?Model
    {
        if (! class_exists($log->subject_type)) {
            return null;
        }

        return $log->subject_type::query()->withoutGlobalScopes()->find($log->subject_id);
    }
}
