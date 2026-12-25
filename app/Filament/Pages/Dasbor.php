<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Anggota\AnggotaResource;
use App\Filament\Resources\BukuKas\BukuKasResource;
use App\Filament\Resources\Galeri\GaleriResource;
use App\Filament\Resources\Jabatan\JabatanResource;
use App\Filament\Resources\Materi\MateriResource;
use App\Filament\Resources\Rantings\RantingResource;
use App\Filament\Resources\RiwayatPerubahan\RiwayatPerubahanResource;
use App\Filament\Resources\Tulisan\TulisanResource;
use App\Filament\Resources\Verifikasi\VerifikasiResource;
use App\Models\Invoice;
use App\Models\Jabatan;
use App\Models\Kehadiran;
use App\Models\Member;
use App\Models\MutasiKas;
use App\Models\Payment;
use App\Models\Post;
use App\Models\Ranting;
use App\Models\Setting;
use App\Models\User;
use App\Support\Kas\BukuKas;
use App\Support\Pengesahan;
use App\Support\Pucuk;
use Filament\Pages\Dashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Meja kerja pengurus: yang perlu diurus sekarang, lalu pekerjaan yang
 * paling sering. Isinya mengikuti hak akses lewat policy yang sama dengan menunya,
 * jadi tidak ada tautan yang berujung ditolak.
 */
class Dasbor extends Dashboard
{
    protected static ?string $navigationLabel = 'Beranda';

    protected static ?string $title = 'Beranda';

    protected string $view = 'filament.dasbor';

    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = auth()->user();
        $jam = now()->hour;

        return [
            'sapaan' => 'Selamat '.match (true) {
                $jam < 4, $jam >= 18 => 'malam',
                $jam < 11 => 'pagi',
                $jam < 15 => 'siang',
                default => 'sore',
            }.', '.$user->nama,
            'hak' => $user->daftarHakAkses(),
            'tugas' => $this->tugas($user),
            'kas' => $user->can('viewAny', MutasiKas::class) ? $this->kas() : null,
            'sering' => $this->palingSering($user),
        ];
    }

    /**
     * Hanya yang memang menunggu tindakan. Yang sudah beres tidak ditulis.
     *
     * @return array<int, array{jumlah: ?int, judul: string, tombol: string, alamat: string}>
     */
    private function tugas(User $user): array
    {
        $tugas = [];
        $tambah = function (int $jumlah, string $judul, string $tombol, string $alamat) use (&$tugas): void {
            if ($jumlah > 0) {
                $tugas[] = compact('jumlah', 'judul', 'tombol', 'alamat');
            }
        };

        if (Persetujuan::canAccess()) {
            $tambah(Pucuk::menungguSuara($user)->count(), 'usulan jabatan menunggu persetujuanmu', 'Putuskan', Persetujuan::getUrl());
        }

        if ($user->can('sahkan', Member::class)) {
            $tambah(Pengesahan::menunggu()->count(), 'Warga menunggu pengesahanmu', 'Sahkan', PengesahanWarga::getUrl());
        }

        if (Absensi::canAccess()) {
            $ranting = $user->rantingAbsensi();
            $dibantah = Kehadiran::with('latihan')->whereNotNull('keberatan')->whereNull('keberatan_selesai')
                ->whereHas('latihan', fn ($q) => $q->when($ranting !== null, fn ($q) => $q->whereIn('ranting_id', $ranting)))->oldest('keberatan_pada')->get();
            $tambah($dibantah->count(), 'catatan hadir dibantah orangnya', 'Periksa', Absensi::getUrl(($l = $dibantah->first()?->latihan) === null ? [] : ['ranting' => $l->ranting_id, 'tanggal' => $l->tanggal->toDateString()]));
        }

        if ($user->can('viewAny', Payment::class)) {
            $tambah(Payment::where('status', 'menunggu')->count(), 'bukti transfer belum diperiksa', 'Periksa', VerifikasiResource::getUrl());
        }

        if ($user->punya('tagihan') && today()->day >= 3) {
            $tambah(Invoice::where('status', 'pending')->where('tipe', 'kas')->distinct()->count('user_id'), 'orang belum membayar kas', 'Ingatkan', LaporanKas::getUrl());
        }

        if ($user->can('ubahStatus', Member::class)) {
            $wilayah = $user->is_guru_besar ? null : $user->cakupan('anggota');
            $tambah(Member::where('status', 'pending')->when($wilayah !== null, fn ($q) => $q->whereIn('ranting_id', $wilayah))->count(), 'pendaftar menunggu persetujuan', 'Tinjau', AnggotaResource::getUrl('index', ['filters' => ['status' => ['value' => 'pending']]]));
        }

        if ($user->is_admin || $user->punya('anggota')) {
            $tambah(Member::where('status', 'aktif')->whereRelation('user', 'harus_ganti_sandi', true)->count(), 'anggota belum mengganti sandi sementara', 'Lihat', AnggotaResource::getUrl('index', ['filters' => ['sandi_sementara' => ['isActive' => true]]]));
        }

        if ($user->can('viewAny', Post::class)) {
            $tambah(Post::where('status', 'draft')->count(), 'tulisan belum diterbitkan', 'Lanjutkan', TulisanResource::getUrl());
        }

        if ($user->can('tata', Jabatan::class)) {
            $tambah(Jabatan::whereRelation('periode', 'aktif', true)->whereNull('user_id')->whereNull('nama_pemegang')->count(), 'jabatan belum ada orangnya', 'Isi', JabatanResource::getUrl());
            $tambah(Ranting::whereNull('jadwal_latihan')->count(), 'ranting belum punya jadwal latihan', 'Isi', RantingResource::getUrl());
        }

        if (Pengaturan::canAccess()) {
            if (blank(Setting::nilai('kontak_pengurus'))) {
                $tugas[] = ['jumlah' => null, 'judul' => 'Nomor WhatsApp pengurus belum diisi', 'tombol' => 'Isi', 'alamat' => Pengaturan::getUrl()];
            }

            // Skrip cadangan di host menulis berkas ini setiap kali berhasil.
            $catatan = storage_path('app/cadangan-terakhir');

            if (app()->isProduction() && (! is_file($catatan) || filemtime($catatan) < now()->subHours(30)->timestamp)) {
                $tugas[] = ['jumlah' => null, 'judul' => 'Cadangan data sudah lebih dari sehari tidak jalan. Hubungi pengelola server', 'tombol' => 'Lihat', 'alamat' => RiwayatPerubahanResource::getUrl()];
            }

            if (! Setting::kantongSiap()) {
                $tugas[] = ['jumlah' => null, 'judul' => 'Tujuan transfer kas belum diisi', 'tombol' => 'Isi', 'alamat' => Pengaturan::getUrl()];
            }
        }

        if ($user->dua_langkah_sejak === null) {
            $tugas[] = ['jumlah' => null, 'judul' => 'Akunmu baru dijaga kata sandi saja', 'tombol' => 'Pasang kode', 'alamat' => route('dua-langkah')];
        }

        return $tugas;
    }

    /**
     * @return array{saldo: int, tunai: int, belum: int, orang: int, alamat: string}
     */
    private function kas(): array
    {
        $buku = app(BukuKas::class);

        return [
            // Sama dengan dana akhir di laporan: isi kantong ditambah uang tunai.
            'saldo' => $buku->saldoSeharusnya() + $buku->tunaiDiTangan(),
            'tunai' => $buku->tunaiDiTangan(),
            'belum' => $buku->belumTertagih(),
            'orang' => Invoice::where('status', 'pending')->distinct()->count('user_id'),
            'alamat' => LaporanKas::getUrl(),
        ];
    }

    /**
     * Paling banyak empat, menurut haknya. Sisanya ada di menu.
     *
     * @return list<array{0: class-string, 1: string, 2: Heroicon}>
     */
    private function palingSering(User $user): array
    {
        return array_slice(array_values(array_filter([
            [PindaiHadir::class, 'Pindai hadir', Heroicon::OutlinedQrCode, true],
            [BukuKasResource::class, 'Catat uang', Heroicon::OutlinedBanknotes, $user->punya('kas')],
            [AnggotaResource::class, 'Cari anggota', Heroicon::OutlinedUsers, true],
            [TulisanResource::class, 'Tulis kabar', Heroicon::OutlinedPencilSquare, true],
            [GaleriResource::class, 'Unggah foto', Heroicon::OutlinedPhoto, true],
            [MateriResource::class, 'Tambah materi', Heroicon::OutlinedPlayCircle, true],
        ], fn (array $m): bool => $m[3] && $m[0]::canAccess())), 0, 4);
    }
}
