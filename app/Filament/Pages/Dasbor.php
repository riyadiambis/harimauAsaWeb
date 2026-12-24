<?php

namespace App\Filament\Pages;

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
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Jabatan;
use App\Models\Member;
use App\Models\MutasiKas;
use App\Models\Payment;
use App\Models\Post;
use App\Models\Ranting;
use App\Models\Setting;
use App\Models\User;
use App\Support\Kas\BukuKas;
use App\Support\Pucuk;
use Filament\Pages\Dashboard;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;

/**
 * Meja kerja pengurus: yang perlu diurus sekarang, lalu apa saja yang bisa
 * diubah. Isinya mengikuti hak akses lewat policy yang sama dengan menunya,
 * jadi tidak ada tautan yang berujung ditolak.
 */
class Dasbor extends Dashboard
{
    protected static ?string $navigationLabel = 'Dasbor';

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
            'perubahan' => $user->can('viewAny', AuditLog::class)
                ? AuditLog::with('actor')->latest('id')->limit(5)->get()
                : null,
            'alamatRiwayat' => RiwayatPerubahanResource::canAccess() ? RiwayatPerubahanResource::getUrl() : null,
            'kelompok' => $this->yangBisaDiubah($user),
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

        if ($user->can('viewAny', Payment::class)) {
            $tambah(Payment::where('status', 'menunggu')->count(), 'bukti transfer belum diperiksa', 'Periksa', VerifikasiResource::getUrl());
        }

        if ($user->punya('tagihan') && today()->day >= 3) {
            $tambah(Invoice::where('status', 'pending')->where('tipe', 'kas')->distinct()->count('user_id'), 'orang belum membayar kas', 'Ingatkan', LaporanKas::getUrl());
        }

        if ($user->can('ubahStatus', Member::class)) {
            $tambah(Member::where('status', 'pending')->count(), 'pendaftar menunggu persetujuan', 'Tinjau', AnggotaResource::getUrl('index', ['filters' => ['status' => ['value' => 'pending']]]));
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
     * @return Collection<string, Collection<int, array{0: class-string, 1: string, 2: string}>>
     */
    private function yangBisaDiubah(User $user): Collection
    {
        $anggota = match (true) {
            $user->is_guru_besar, $user->punya('anggota') => 'Setujui pendaftar, ubah sabuk, tingkat, ranting, dan status',
            $user->is_admin => 'Betulkan nama, atur hak akses, dan reset sandi',
            $user->punya('tingkat') => 'Ubah tingkat dan sabuk',
            default => null,
        };

        return collect([
            'Anggota' => [
                [AnggotaResource::class, 'Data anggota', $anggota],
            ],
            // Guru Besar hanya membaca kas, jadi bagiannya cukup ringkasan di atas.
            'Kas' => $user->punya('tagihan') || $user->punya('kas') ? [
                [VerifikasiResource::class, 'Periksa pembayaran', 'Setujui atau tolak bukti transfer'],
                [TagihanResource::class, 'Tagihan', 'Catat bayar tunai dan hapus denda'],
                [BukuKasResource::class, 'Buku kas', 'Catat uang masuk dan keluar'],
                [KumpulanResource::class, 'Kumpulan dana', 'Buat dan tagihkan dana kegiatan'],
                [PeriodKasResource::class, 'Bulan iuran', 'Terbitkan atau tutup iuran satu bulan'],
            ] : [],
            'Struktur' => [
                [JabatanResource::class, 'Susunan pengurus', 'Ganti jabatan dan orangnya'],
                [Persetujuan::class, 'Jabatan pusat', 'Guru Besar, Ketua Perguruan, Wakil Ketua, dan pergantiannya'],
                [PeriodeResource::class, 'Masa jabatan', 'Mulai masa kepengurusan baru'],
                [RantingResource::class, 'Ranting', 'Ubah nama, jadwal, dan tempat latihan'],
                [WilayahResource::class, 'Cabang', 'Tambah atau ubah cabang'],
                [RiwayatGuruBesarResource::class, 'Riwayat Guru Besar', 'Ubah nama, masa, dan fotonya'],
            ],
            'Latihan' => [
                [Absensi::class, 'Absensi latihan', 'Tandai siapa yang hadir hari ini'],
                [MateriResource::class, 'Materi jurus', 'Tambah, ubah, atau hapus video'],
                [KategoriMateriResource::class, 'Kategori materi', 'Atur kelompok videonya'],
            ],
            'Konten' => [
                [TulisanResource::class, 'Kabar', 'Tulis artikel dan pengumuman'],
                [GaleriResource::class, 'Galeri', 'Unggah dan urutkan foto'],
            ],
            'Sistem' => [
                [Pengaturan::class, 'Pengaturan', 'Iuran, denda, kontak, dan yang tampil untuk umum'],
            ],
        ])
            ->map(fn (array $menu): Collection => collect($menu)->filter(fn (array $m): bool => $m[2] !== null && $m[0]::canAccess())->values())
            ->filter(fn (Collection $menu): bool => $menu->isNotEmpty());
    }
}
