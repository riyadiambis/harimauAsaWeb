@php
    $pengurus = App\Models\Setting::tautanPengurus('Halo, saya mau bertanya tentang data saya di web Harimau Asa.');
    $bagian = [
        'Data yang disimpan' => [
            'Saat mendaftar: nama, username, nomor WhatsApp, ranting, dan keterangan kamu sudah 18 tahun atau diizinkan orang tua atau wali. Umur dan tanggal lahir tidak disimpan.',
            'Selama menjadi anggota: nomor induk, tingkat, sabuk, jabatan, catatan hadir latihan, tagihan, pembayaran, foto bukti transfer, dan foto kartu kalau kamu Warga dan memasangnya. Foto kartu hanya dilihat kamu dan pengurus.',
            'Untuk keamanan: kata sandi yang sudah diacak sehingga tidak bisa dibaca siapa pun, alamat jaringan, dan jenis perangkat yang sedang masuk.',
        ],
        'Dipakai untuk apa' => [
            'Mengurus keanggotaan, latihan, iuran, dan laporan perguruan.',
            'Menghubungimu soal urusan perguruan.',
            'Menjaga akun dan mencari tahu kalau ada perubahan data yang keliru.',
        ],
        'Kalau kamu masuk dengan Google' => [
            'Web ini hanya menerima nomor akun dan alamat emailmu dari Google, untuk mengenali bahwa itu kamu.',
            'Isi Gmail, Drive, kontak, dan foto Google tidak diminta dan tidak bisa dibuka.',
            'Tautannya bisa kamu lepas kapan saja di Profil saya. Alamat emailnya langsung dihapus dari akunmu.',
        ],
        'Siapa yang bisa melihat' => [
            'Nomor WhatsApp dan urusan kas hanya dilihat kamu dan pengurus yang bertugas.',
            'Nama dan sabuk anggota aktif bisa tampil di halaman Struktur, sesuai keputusan pengurus.',
            'Orang yang memindai QR di Kartu Tanda Warga melihat nama, nomor warga, kedudukan, dan rantingmu. Web mencatat berapa kali QR-nya dipindai dan kapan terakhir, tanpa mencatat siapa yang memindai. Siswa tidak berkartu. QR siswa hanya berlaku sebentar, dan yang memindainya melihat nama, nomor siswa, sabuk, ranting, dan siapa yang menerimanya.',
            'Data tidak dijual dan tidak dipakai untuk iklan.',
        ],
        'Layanan lain yang terlibat' => [
            'Database dicadangkan tiap malam dan disimpan 30 hari. Salinannya di GitHub dikunci dan tidak terbuka untuk umum.',
            'Kalau kamu menyalakan pengingat, browsermu memakai layanan notifikasi miliknya. Nama dan jumlah tagihan tidak dikirim ke sana.',
            'Kalau pembayaran QRIS otomatis dipakai, Midtrans memproses nomor dan jumlah tagihannya.',
            'Video materi diputar dari YouTube, yang punya aturan privasinya sendiri.',
        ],
        'Hakmu' => [
            'Melihat dan membetulkan datamu di Profil saya, atau meminta pengurus membetulkannya.',
            'Meminta akunmu ditutup dan datamu dihapus. Catatan kas yang sudah masuk laporan perguruan bisa tetap disimpan.',
        ],
        'Cookie' => [
            'Web ini hanya memakai cookie yang dibutuhkan supaya kamu tetap masuk. Tidak ada cookie iklan atau pelacak.',
        ],
    ];
@endphp

<x-layout.publik judul="Kebijakan privasi" pengantar="Data apa yang disimpan web Pertalian Silat Harimau Asa, dan dipakai untuk apa.">
    <div class="flex max-w-[44em] flex-col gap-10">
        @foreach ($bagian as $judul => $isi)
            <section>
                <h2 class="font-judul text-[26px] leading-tight font-bold">{{ $judul }}</h2>
                <ul class="mt-3 list-disc space-y-2 pl-6">
                    @foreach ($isi as $baris)<li>{{ $baris }}</li>@endforeach
                </ul>
            </section>
        @endforeach
        <section>
            <h2 class="font-judul text-[26px] leading-tight font-bold">Bertanya</h2>
            <p class="mt-3">@if ($pengurus)<x-tautan :href="$pengurus" target="_blank" rel="noopener">Hubungi pengurus lewat WhatsApp</x-tautan>.@else Tanyakan langsung ke pengurus perguruan di tempat latihan.@endif</p>
            <p class="mt-3 text-ink-muted">Terakhir diubah 23 Desember 2026.</p>
        </section>
    </div>
</x-layout.publik>
