<?php

namespace Database\Seeders;

use App\Models\Post;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Empat tulisan pertama dari AD/ART (PRD v5 bab 6.6). Yang sudah ada, termasuk
 * yang sudah disunting atau dihapus Editor, tidak disentuh lagi.
 */
class ArtikelAwalSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->daftar() as $i => [$slug, $judul, $ringkasan, $gambar, $konten]) {
            if (Post::withTrashed()->where('slug', $slug)->exists()) {
                continue;
            }

            // Disalin ke disk public supaya Editor bisa menggantinya seperti
            // gambar lain, dan tidak hilang saat tulisannya disimpan ulang.
            $cover = "tulisan/awal-{$gambar}.webp";
            Storage::disk('public')->put($cover, (string) file_get_contents(public_path("gambar/{$gambar}.webp")));

            Post::create([
                'tipe' => 'artikel',
                'slug' => $slug,
                'judul' => $judul,
                'ringkasan' => $ringkasan,
                'cover_path' => $cover,
                'konten' => $konten,
                'status' => 'terbit',
                'published_at' => now()->subMinutes($i),
            ]);
        }
    }

    /**
     * @param  array<string, string>  $butir
     */
    private function daftarButir(array $butir): string
    {
        return '<ul>'.implode('', array_map(
            fn (string $nama, string $isi): string => "<li><strong>{$nama}.</strong> {$isi}</li>",
            array_keys($butir),
            $butir,
        )).'</ul>';
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: string, 3: string, 4: string}>
     */
    private function daftar(): array
    {
        return [
            // ART Pasal 3, 4, 10.
            ['enam-hal-yang-diuji', 'Enam hal yang diuji saat kenaikan tingkat', 'Ujian tidak hanya soal jurus. Ada tes tertulis, mental, fisik, teknik, dan sambung.', 'ujian',
                '<p>Ujian kenaikan tingkat diadakan rata-rata setiap dua bulan. Penilainya Guru Besar dan pelatih.</p><h2>Yang diuji</h2>'
                .$this->daftarButir([
                    'Tertulis' => 'Pengetahuan tentang perguruan, etika, dan dasar pencak silat.',
                    'Mental' => 'Ketahanan, disiplin, dan kesiapan menghadapi tekanan.',
                    'Fisik' => 'Kekuatan, stamina, dan kebugaran.',
                    'Teknik' => 'Penguasaan teknik dasar bela diri.',
                    'Jurus' => 'Jurus perguruan sesuai tingkat yang dijalani.',
                    'Sambung' => 'Menerapkan teknik langsung dalam pertarungan latihan.',
                ])
                .'<h2>Selain nilai ujian</h2><p>Kedisiplinan, sikap, dan kesetiaan terhadap perguruan ikut dinilai. Peserta memakai sakral lengkap sesuai ketentuan.</p>'],
            // ART Pasal 5, 11.
            ['persiapan-pengesahan-warga', 'Yang perlu disiapkan sebelum pengesahan warga', 'Lulus dari sabuk oren ke merah, lalu siapkan lima perlengkapan ini.', 'pengesahan',
                '<p>Pengesahan adalah penerimaan resmi seorang anggota menjadi warga penuh. Yang boleh ikut adalah anggota yang sudah lulus ujian dari sabuk oren ke merah.</p><h2>Perlengkapan calon warga</h2>'
                .$this->daftarButir([
                    'Baju sakral' => 'Bersih, sudah dicuci, dan sudah dijahitkan lambang perguruan.',
                    'Dua garis kuning' => 'Dijahit di lengan kanan, dengan kain kuning di bagian dalam lengan.',
                    'Sabuk merah' => 'Panjangnya 2,5 sampai 3 meter.',
                    'Ikat kepala merah' => 'Dililitkan atau diikat di bagian dahi.',
                    'Daun hanjuang' => 'Dicari sendiri oleh calon warga.',
                ])
                .'<h2>Saat hari pengesahan</h2><p>Prosesi dipimpin pelatih atau pengurus yang berwenang dan dijalankan dengan khidmat sesuai tradisi perguruan.</p>'],
            // ART Pasal 2.
            ['arti-enam-warna-sabuk', 'Arti enam warna sabuk', 'Dari harimau yang baru tumbuh kuku sampai harimau putih.', 'jurus',
                '<p>Setiap sabuk menggambarkan satu tahap hidup seekor harimau. Tiga sabuk pertama untuk anggota, tiga berikutnya untuk warga.</p><h2>Enam tingkat</h2>'
                .$this->daftarButir([
                    'Hitam atau polos' => 'Murid baru, seperti harimau yang baru tumbuh kuku.',
                    'Kuning' => 'Mulai berkembang, seperti harimau yang mulai tumbuh ekor.',
                    'Oren' => 'Kemampuan mulai terbentuk, seperti harimau yang mulai berloreng.',
                    'Merah, warga tingkat 1' => 'Harimau muda yang mulai punya kekuatan dan tanggung jawab.',
                    'Merah, warga tingkat 2' => 'Harimau dewasa yang matang dalam kemampuan.',
                    'Putih, warga tingkat 3' => 'Harimau putih. Ilmunya matang, bijaksana, dan bisa mengendalikan diri.',
                ])
                .'<h2>Falsafah di baliknya</h2><p>Semakin berilmu, semakin merunduk. Sabuk yang lebih tinggi berarti tanggung jawab yang lebih besar.</p>'],
            ['pedoman-perguruan-disahkan', 'Pedoman perguruan disahkan di Samarinda', 'Perguruan kini punya Anggaran Dasar, Anggaran Rumah Tangga, dan haluan tertulis.', 'latihan',
                '<p>Pertalian Silat Harimau Asa kini punya pedoman tertulis. Isinya Anggaran Dasar, Anggaran Rumah Tangga, dan Garis Besar Haluan Perguruan.</p><h2>Yang diatur di dalamnya</h2>'
                .$this->daftarButir([
                    'Kepengurusan' => 'Pengurus dipilih lewat musyawarah dengan masa jabatan lima tahun.',
                    'Latihan' => 'Paling sedikit dua kali seminggu, sore atau malam.',
                    'Keanggotaan' => 'Syarat masuk, hak, kewajiban, dan etika anggota.',
                    'Keuangan' => 'Laporan dibuat paling sedikit sekali dalam tiga bulan.',
                    'Cabang dan ranting' => 'Pembentukannya harus disetujui Guru Besar.',
                ])
                .'<h2>Mengubah pedoman</h2><p>Perubahan Anggaran Dasar hanya bisa dilakukan lewat musyawarah perguruan.</p>'],
        ];
    }
}
