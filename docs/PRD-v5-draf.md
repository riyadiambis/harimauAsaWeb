# PRD Web Pertalian Silat Harimau Asa v5.0 (draf)

**Tanggal:** 22 Desember 2026
**Penyusun:** Rahmat Riyadi
**Status:** DRAF revisi 2. Kebuntuan sudah diberi jalan keluar di bab 13, tinggal disetujui. Sampai disetujui, `docs/PRD.md` v4.0 tetap berlaku.
**Desain:** https://claude.ai/artifact/Djso8qhPy4CuZgWwPrTNSu
**Demo tanpa backend:** https://riyadiambis.github.io/harimauAsaWeb/ (branch `demo-tampilan`)
**Repo:** github.com/riyadiambis/harimauAsaWeb

## 0. Cara membaca

- PRD ini menjelaskan apa yang dibangun, untuk siapa, dan kapan dianggap selesai.
- Rincian teknis per fitur tetap di `docs/fitur/*.md`. Kalau berbeda soal perilaku fitur, file fitur yang menang.
- Skema database lengkap tetap di PRD v4.0 bab 8, dengan koreksi di bab 8 dokumen ini. Rombak desain tidak mengubah tabel. Yang berubah hanya karena menutup celah di bab 13.
- Kode aturan BR, A, B, dan C tidak diganti nomornya, karena sudah dipakai di kode dan tes.

### Yang berubah dari v4.0

| Bagian | Perubahan |
|---|---|
| Format | Ditambah cerita pengguna, prioritas, spesifikasi per layar, cek layar yang kurang, titik uji, dan tiket kerja |
| Desain | Soft minimalism diganti tema malam di tepi sungai, dengan ilustrasi buatan Gemini |
| Android | Versi HP dirancang sebagai tampilan sendiri, bukan versi web yang dikecilkan |
| Isi | Dicocokkan dengan AD/ART/GBHP yang disahkan 10 April 2026 |
| Alur uang | Ditutup tujuh celah: denda bisa dihindari, saldo tidak mungkin cocok, dan lainnya (bab 13.2) |
| Hosting | Ditambah biaya dan syarat sebelum tayang (bab 10) |
| Koreksi | `iuran_override` dihapus, status `ditolak` masuk, aturan B-13 sampai B-21 diakui |

Yang TIDAK berubah: tiga sumbu keanggotaan, besaran iuran dan denda, stack, dan urutan fitur 03 sampai 07.

## 1. Ringkasan

Satu aplikasi web untuk Pertalian Silat Harimau Asa. Sisi publik memperkenalkan perguruan. Sisi anggota mengurus kas, pengumuman, dan materi jurus. Aplikasi dipasang di server sendiri. Pembayaran lewat QRIS Midtrans yang lunas sendiri, dengan transfer biasa sebagai cadangan (BR-32 sampai BR-35 di PRD.md).

### Masalah yang dipecahkan

| Sekarang | Dengan aplikasi ini |
|---|---|
| Sekben menagih satu per satu | Tagihan terbit sendiri tanggal 1 |
| Denda dihitung manual | Denda bertambah sendiri, ada batasnya |
| Catatan kas rawan hilang | Riwayat permanen, anggota bisa melihat sendiri |
| Bukti transfer tersebar di WhatsApp | Terkumpul di satu antrean |
| Struktur dan materi tidak terdokumentasi | Bagan per periode dan pustaka video |
| Belum ada halaman resmi | Beranda, profil, kabar, dan galeri |

## 2. Pengguna

| Pengguna | Bisa | Tidak bisa |
|---|---|---|
| Pengunjung | Membaca halaman publik, mendaftar | Melihat kas, materi, dan pengumuman internal |
| Anggota | Melihat data diri, pengumuman internal, kumpulan | Membuka materi jurus |
| Warga | Semua hak Anggota, kas bulanan, materi jurus | Mengubah sabuk atau rantingnya sendiri setelah terisi |
| Editor | Mengelola artikel, pengumuman, galeri, beranda | Mengubah data anggota dan kas |
| Guru Besar | Mengubah tingkat, sabuk, jabatan, status, materi | Mengurus kas dan hak akses |
| Sekben Umum | Semua hak Guru Besar dan seluruh urusan kas | Memberi hak akses |
| Admin | Pengaturan sistem dan hak akses | Mengubah sabuk, jabatan, dan kas |

Tiga hal ini terpisah dan tidak saling memengaruhi:

1. **Tingkat keanggotaan** (`anggota` atau `warga`) menentukan kewajiban kas.
2. **Hak akses** (empat kolom boolean) menentukan apa yang boleh dilakukan.
3. **Jabatan** hanya label di bagan. Warga yang jadi Guru Besar tetap Warga dan tetap membayar kas.

## 3. Tujuan dan batas

### Tujuan
1. Sekben tidak lagi menerbitkan tagihan atau menghitung denda secara manual.
2. Anggota bisa melihat status kasnya kapan saja.
3. Setiap perubahan uang, keanggotaan, dan jabatan punya jejak audit.
4. Perguruan punya halaman publik yang layak dibagikan.
5. Biaya bulanan mendekati nol.

### Bukan tujuan versi 1
Aplikasi native, absensi, ujian kenaikan tingkat, kuis atau progres di materi, cicilan, banyak perguruan, dan chat realtime.

## 4. Cerita pengguna

1. Sebagai pengunjung, aku melihat asal-usul dan waktu latihan, supaya tahu ini perguruan seperti apa.
2. Sebagai calon anggota, aku mendaftar dengan username tanpa email, supaya tidak gagal di langkah pertama.
3. Sebagai anggota, aku melihat tingkat sabukku dan apa yang berikutnya, supaya punya arah.
4. Sebagai warga, aku melihat bulan mana yang belum lunas dalam sekali pandang.
5. Sebagai warga, aku membayar lewat HP dan tahu jumlah yang harus ditransfer sampai angka terakhir.
6. Sebagai warga, aku melihat buktiku sedang diperiksa, supaya tidak perlu bertanya di WhatsApp.
7. Sebagai warga, aku membuka video jurus untuk mengulang latihan.
8. Sebagai Sekben, aku memeriksa bukti satu per satu dari satu antrean.
9. Sebagai Sekben, aku membebaskan denda dengan alasan yang tercatat.
10. Sebagai Guru Besar, aku menaikkan tingkat anggota tanpa menyentuh urusan kas.
11. Sebagai Editor, aku memasang foto dan pengumuman tanpa bantuan programmer.
12. Sebagai Admin, aku memberi dan mencabut hak akses tanpa bisa mengubah sabuk.

## 5. Kebutuhan fungsi

### P0: wajib sebelum dipakai untuk uang sungguhan

| Fitur | Isi | Diterima bila | Status |
|---|---|---|---|
| 01 Autentikasi | Daftar, masuk, ganti sandi paksa | Skenario uji di file 01 lulus | Selesai |
| 02 Anggota dan struktur | Tingkat, sabuk, ranting, jabatan, audit | Skenario uji di file 02 lulus | Selesai |
| 03 Periode dan tagihan | Tagihan terbit tanggal 1 | Dijalankan dua kali tidak menggandakan tagihan | Selesai |
| 04 Denda | Tambah Rp1.000 setiap tanggal 6, maksimal 3 kali, dimatikan sampai disahkan musyawarah | Telat 4 bulan, denda tetap Rp3.000 | Selesai |
| 05 Pembayaran | Kode unik, QRIS, unggah bukti | Dua orang bersamaan mendapat nominal berbeda | Selesai |
| 06 Verifikasi dan buku kas | Setujui atau tolak dengan alasan, catat uang masuk dan keluar | Setiap keputusan masuk audit, saldo tercatat sama dengan kantong | Selesai |
| 07 Dasbor dan Profil saya | Rumah kas, tagihan, sabuk, pengumuman, isi nomor warga dan ranting | Isi berbeda untuk Warga dan Anggota | Selesai |

### P1: melengkapi (selesai)
08 Kumpulan, 09 Profil dan struktur publik, 10 Artikel dan pengumuman, 11 Beranda dan galeri, 12 Laporan dan rekonsiliasi.

### P2: menyusul
13 Materi jurus, pemasangan di layar utama HP, dan pembayaran otomatis lewat QRIS sudah selesai. Pembaca bukti transfer dengan AI tidak lagi diperlukan, karena QRIS lunas tanpa bukti.

### Tambahan di luar rencana awal (23 Desember 2026)
- **A-13 Kode masuk dua langkah**, pilihan tiap orang di `/dua-langkah`, dianjurkan di dasbor panel. Memenuhi syarat 5 bab 10 tanpa layanan luar. Yang HP-nya hilang dibantu Admin lain, atau `akun:matikan-dua-langkah` di server.
- **A-14 Sesi ikut berakhir**: anggota yang dinonaktifkan langsung dikeluarkan di permintaan berikutnya, dan reset sandi mengeluarkan semua perangkat yang masih masuk.
- **Kuitansi** untuk tagihan lunas di `/kas/{id}/kuitansi`, bisa dicetak atau disimpan sebagai PDF.
- **Peta situs** di `/peta-situs.xml`. Mesin pencari masih ditolak lewat `X-Robots-Tag` di nginx sampai memakai domain sendiri.

## 6. Layar

"Ada" berarti sudah digambar di kanvas desain.

| Layar | Alamat | Tugas utama | Desain |
|---|---|---|---|
| Beranda publik | `/` | Paham perguruannya, lalu mendaftar | Web, HP |
| Profil | `/profil` | Membaca asal-usul, visi, misi, arti lambang | Web, HP |
| Struktur | `/struktur` | Melihat pengurus, warga, dan anggota | Web, HP |
| Kabar dan isi artikel | `/artikel`, `/pengumuman` | Membaca kabar | Web, HP |
| Galeri | `/galeri` | Melihat foto kegiatan | Web, HP |
| Masuk, Daftar, Menunggu persetujuan | `/masuk`, `/daftar` | Membuat akun dan masuk | Web, HP |
| Dasbor Warga | `/dashboard` | Tahu apa yang harus dibayar | Web, HP |
| Dasbor Anggota | `/dashboard` | Melihat sabuk, data diri, dan kumpulan | Web, HP |
| Cara menjadi Warga | `/menjadi-warga` (usulan) | Tahu langkah berikutnya | HP |
| Kas | `/kas` | Melihat bulan yang belum lunas | Web, HP |
| Bayar | `/kas/{id}/bayar` | Transfer dan unggah bukti | Web, HP |
| Bukti terkirim, ditolak, kode habis | `/kas/{id}/bayar` | Tahu langkah setelah membayar | HP |
| Kumpulan | `/kumpulan` | Membayar dana insidental | Web, HP |
| Materi dan isi materi | `/materi` | Memilih dan menonton video | Web, HP |
| Pengumuman internal | `/pengumuman-internal` | Membaca kabar anggota | Web, HP |
| Profil saya | `/profil-saya` | Mengisi nomor warga dan sandi | Web, HP |
| Verifikasi Sekben | `/admin/verifikasi` | Memeriksa bukti | Web, HP |
| Panel pengelola lain | `/admin/*` | Mengelola data | Memakai Filament |

### 6.1 Beranda publik
- **Terlihat:** nama perguruan, ajakan mendaftar, falsafah, asal-usul singkat, enam tingkat sabuk, waktu latihan, kabar, galeri, syarat anggota.
- **Bisa dilakukan:** memilih sabuk untuk melihat bagian harimau yang menyala, membuka kabar, mendaftar, masuk.
- **Tidak boleh:** mengalihkan orang ke `/masuk`, menampilkan username, atau memuat kode rahasia perguruan.
- **Kosong:** bagian kabar dan galeri disembunyikan kalau belum ada isinya.

### 6.2 Dasbor Warga
- **Terlihat:** tagihan yang harus dibayar, rumah kas 12 bulan, riwayat, harimau sesuai sabuk, pengumuman.
- **Menu HP:** Beranda, Kas, Materi, Kabar, Saya. Kumpulan dibuka dari pintasan di Beranda.
- **Semua lunas:** tombol Bayar hilang dan muncul "Kasmu lunas semua".

### 6.2b Dasbor Anggota (belum Warga)
- **Terlihat:** harimau sesuai sabuk dan urutan tingkatnya, data diri (NIA, tingkat, ranting, tanggal bergabung), kumpulan yang perlu dibayar, pengumuman internal, dan cara menjadi Warga.
- **Menu HP:** Beranda, Kumpulan, Kabar, Saya.
- **Tidak boleh:** menampilkan rumah kas, kas bulanan, atau materi jurus. Membuka `/kas` dan `/materi` lewat alamat langsung juga ditolak.
- **Saat disahkan jadi Warga:** tampilan berganti ke Dasbor Warga. Kas muncul mulai bulan berikutnya (BR-11).

### 6.3 Kas
- **Terlihat:** satu jendela per bulan. Mengetuk jendela menampilkan status bulan itu.

| Status | Bentuk jendela |
|---|---|
| Lunas | Dua daun menyala |
| Sedang diperiksa | Satu daun menyala |
| Belum bayar | Gelap dengan tanda seru |
| Tidak ada tagihan | Garis putus-putus |

Bentuknya berbeda, jadi tetap terbaca tanpa mengandalkan warna.

### 6.4 Bayar
- **Terlihat:** nominal dengan dua angka kode yang ditonjolkan, sisa waktu, QRIS, nomor kantong.
- **Bisa dilakukan:** menyimpan gambar QRIS, menyalin nomor, mengunggah bukti.
- **Setelah unggah:** status menjadi "Diperiksa" dan kembali ke Kas.
- **Kode habis waktu:** nominal lama disembunyikan, muncul tombol "Minta kode baru".
- **Ditolak:** alasan dari Sekben tampil di atas, lalu bukti bisa diunggah ulang.
- **Sudah telanjur transfer:** bukti tetap bisa diunggah tanpa kode. Sekben mencocokkannya manual (BR-26).
- **Kode tidak tersedia:** "Sedang banyak yang membayar, coba lagi beberapa menit lagi."

### 6.5 Struktur
- **Web:** bagan bertingkat. **HP:** daftar menjorok yang bisa dibuka dan ditutup.
- **Isi awal:** Guru Besar Ahmad Syifa Aqmal, Ketua Perguruan Akhmad Nur Afdan, Sekretaris dan Bendahara Nur Hidayatullah (halaman pengesahan AD/ART). Nama Ketua Cabang dan Ketua Ranting belum ada di sumber mana pun.
- Jabatan tanpa pemegang ditulis "Belum diisi". Pilihan masa kepengurusan baru muncul kalau arsipnya lebih dari satu.
- Yang berstatus `pending`, `ditolak`, `non_aktif`, atau `alumni` tidak tampil di daftar anggota.

### 6.6 Isi awal halaman publik
Empat artikel pertama sudah ditulis dari AD/ART dan tampil di demo, jadi halaman Kabar tidak kosong saat tayang:

| Artikel | Sumber |
|---|---|
| Enam hal yang diuji saat kenaikan tingkat | ART Pasal 3, 4, 10 |
| Yang perlu disiapkan sebelum pengesahan warga | ART Pasal 5, 11 |
| Arti enam warna sabuk | ART Pasal 2 |
| Pedoman perguruan disahkan di Samarinda | Halaman pengesahan |

"Kegiatan rutin" (ujian, pengesahan, musyawarah, sosial) diambil dari ART Pasal 14 dan tidak bertanggal. Bagian "Pengumuman" baru muncul kalau Editor menerbitkan pengumuman sungguhan.

### 6.7 Cek layar yang kurang
- Halaman buku kas untuk Sekben: uang masuk, uang keluar, dan rekonsiliasi (BR-28).
- Versi web untuk bukti terkirim, bukti ditolak, dan kode habis waktu.
- Keadaan kosong: belum ada materi, belum ada kabar, belum ada kumpulan.
- Pesan galat formulir: username sudah dipakai, sandi salah, akun menunggu persetujuan.
- Laporan 3 bulanan dan rekonsiliasi kas.
- Tema gelap baru dicontohkan untuk Beranda dan Kas di HP.

## 7. Aturan bisnis

Aturan uang adalah bagian paling penting. BR-1 sampai BR-20 di v4.0 tetap berlaku. Intinya:

| Kode | Aturan |
|---|---|
| BR-1 | Nominal tidak pernah diubah langsung, selalu lewat baris `invoice_items` |
| BR-2 | Laporan memakai `nominal_tagihan`, pencocokan transfer memakai `nominal_bayar` |
| BR-3 | Denda maksimal 3 kali, dijaga unique index di database |
| BR-4 | Semua job aman dijalankan berulang |
| BR-5 | Denda tidak ditambahkan selama kode unik masih aktif |
| BR-6, BR-7 | Nominal transfer yang aktif harus unik. Kalau kode habis, minta coba lagi |
| BR-8 | Data pembayaran tidak dihapus permanen |
| BR-9 | Tangkapan layar tidak pernah meluluskan pembayaran secara otomatis |
| BR-10 | Kas bulanan hanya untuk Warga berstatus aktif (lihat P1 dan BR-30) |
| BR-11 | Warga baru ditagih mulai bulan berikutnya |
| BR-12 sampai BR-15 | Jabatan teks bebas, satu periode aktif, wewenang terpisah |
| BR-16 | Zona waktu Asia/Makassar |
| BR-17 | Audit untuk uang, keanggotaan, jabatan, dan hak akses |
| BR-18 | Kantong kas tidak dipakai untuk hal lain |
| BR-19 | Username tidak tampil di halaman publik |
| BR-20 | Materi hanya untuk Warga, video berstatus unlisted |

### Tambahan v5.0 (usulan)
- **BR-21** Kode angka, kode bentuk, dan isi sumpah warga tidak dimuat di halaman publik, artikel, atau galeri.
- **BR-22** Usia minimal 14 tahun berarti sebagian anggota masih anak. Halaman publik hanya menampilkan nama dan sabuk anggota. Nomor HP, usia, dan sekolah tidak ditampilkan.
- **BR-23** Laporan keuangan bisa dibuat per 3 bulan, mengikuti AD Pasal 23.

### Aturan penutup celah (usulan, alasannya di bab 13.2)
- **BR-24** Denda tidak bertambah selama bukti berstatus `menunggu_verifikasi`. Kalau ditolak, ada tenggang 3 hari, sekali per tagihan. Setelah itu denda dihitung seperti biasa.
- **BR-25** `kas:terapkan-denda` berjalan **setiap hari** pukul 00:05. Jumlah denda yang seharusnya = banyaknya tanggal 6 yang sudah lewat sejak bulan tagihan, paling banyak 3. Job hanya menambah kekurangannya.
- **BR-26** `kas:lepas-kode` tidak menyentuh tagihan yang sudah punya bukti. Nominalnya tetap terkunci sampai diputuskan. Transfer tanpa kode aktif boleh diunggah dan dicocokkan manual. Kalau uangnya kurang karena denda baru, Sekben memilih menolak atau membebaskan dendanya.
- **BR-27** `kas:terbitkan-tagihan` berjalan **setiap hari**, bukan hanya tanggal 1. Karena idempoten, bulan yang terlewat saat server mati tertambal sendiri. Periode `ditutup` tetap tidak disentuh.
- **BR-28** Setiap uang masuk dan keluar kantong tercatat di `mutasi_kas`. Saldo seharusnya = saldo awal + transfer disetujui (jumlah asli, termasuk angka kode) + setoran tunai + pemasukan lain - pengeluaran. Angka inilah yang dibandingkan dengan saldo kantong.
- **BR-29** Pembayaran yang ditanggung perguruan memakai metode `subsidi` dengan uang diterima Rp0, bukan `tunai`.
- **BR-30** Siapa yang ditagih dibaca dari `settings.tingkat_wajib_iuran`, isi awal `["warga"]`. Perubahan berlaku untuk periode berikutnya.
- **BR-31** Denda hanya berjalan kalau `settings.denda_aktif` bernilai benar, isi awal **mati**. Saat dinyalakan, denda hanya berlaku untuk periode yang terbit sesudahnya.

### Simulasi kas

| Tanggal | Kejadian | Tagihan |
|---|---|---|
| 1 Agustus | Tagihan terbit | Rp5.000 |
| 6 Agustus | Denda ke-1 | Rp6.000 |
| 6 September | Denda ke-2 | Rp7.000 |
| 6 Oktober | Denda ke-3 | Rp8.000 |
| Setelahnya | Tidak bertambah | Rp8.000 |

## 8. Data

Skema mengikuti PRD v4.0 bab 8 dengan koreksi berikut:

| Tabel | Koreksi | Sumber |
|---|---|---|
| `members` | `iuran_override` dihapus | Fitur 03 |
| `members` | `nia` kosong selama pending, format `2026-0001` | B-12 |
| `members` | `no_warga` tepat 8 digit | B-13 |
| `members` | Status `ditolak` ditambahkan, belum ada di kode | B-18 |
| `audit_logs` | Kolom `alasan` ditambahkan, belum ada di kode | B-18 |
| `invoice_items` | `urutan_denda` wajib terisi, 0 untuk iuran | Fitur 03 |

Tambahan untuk menutup celah:

```
payments
  nominal_diterima   integer unsigned   -- uang yang benar-benar masuk
  metode             tambah nilai: subsidi

mutasi_kas                              -- uang di luar pembayaran tagihan
  id, jenis enum(masuk|keluar),
  kategori enum(saldo_awal|setoran_tunai|donasi|pengeluaran|biaya_bank|koreksi),
  nominal, tanggal, keterangan, bukti_path (nullable),
  dicatat_oleh (FK users), diketahui_oleh (FK users, nullable),
  timestamps, deleted_at

settings           + tingkat_wajib_iuran, denda_aktif, kontak_pengurus
```

`diketahui_oleh` mengikuti AD Pasal 22: pemakaian dana harus diketahui Ketua Perguruan atau Guru Besar. Donasi dicatat karena diwajibkan AD Pasal 21.

Rombak desain tidak butuh tabel baru. Rumah kas dibaca dari `invoices`. Harimau dibaca dari `tingkatan_urutan`.

## 9. Desain

### Gagasan
Malam latihan di tepi sungai, dengan lamin yang lampunya menyala. Dua unsur jadi tanda pengenal:

1. **Rumah kas.** Lamin dengan 12 jendela, menggantikan pita 12 bulan. Jendela menyala saat kas bulan itu lunas.
2. **Harimau yang tumbuh.** Enam ilustrasi mengikuti filosofi sabuk di ART Pasal 2: tumbuh kuku, tumbuh ekor, mulai berloreng, harimau muda, harimau dewasa, lalu harimau putih.

### Ilustrasi
- Dibuat dengan Gemini dalam satu gaya: enam harimau, empat adegan latihan, enam unsur lambang, dan delapan ikon.
- Ilustrasi mengisi tempat foto sampai ada foto asli. Foto kegiatan sungguhan tetap lebih baik untuk galeri.
- Logo resmi memakai berkas dari AD/ART dan tidak digambar ulang.
- Seragam, mandau, tombak, dan prosesi di gambar perlu dicek pengurus sebelum tayang resmi.
- Ikon menu tetap garis sederhana supaya terbaca di ukuran 24 px.

### Warna

| Nama | Nilai | Dipakai untuk |
|---|---|---|
| malam | `#0d1840` | Menu, teks di atas jingga |
| nila | `#12214f` | Panel gelap |
| biru | `#1d3576` | Tautan, ikon |
| tinta | `#14214a` | Teks utama |
| tinta-redup | `#2f3b60` | Keterangan |
| jingga | `#f2913d` | Tombol utama dan menu aktif |
| lampu | `#ffc061` | Yang menyala di latar gelap |
| senja | `#ffb877` | Kartu sekunder |
| kabut | `#edf1fb` | Latar halaman |
| putih | `#ffffff` | Kartu |

Status selalu memakai tulisan, tidak hanya warna. Teks di atas jingga memakai `malam`, bukan putih.

### Huruf dan bentuk
- Judul dan nominal 24 px ke atas: Gabarito 700, jarak baris 1,16. Selain itu Plus Jakarta Sans 500 sampai 700.
- Font disimpan di aplikasi sendiri, tidak diambil dari Google, supaya tetap tampil di jaringan lambat.
- **Teks paling kecil 16 px di semua layar**, termasuk keterangan, lencana, dan label bulan.
- Teks di atas ilustrasi harus putih, tebal 600, dan berbayang. Tidak ada bintang atau hiasan di belakang huruf.
- Lembar besar 36 sampai 48 px, kartu 28 px, tombol berbentuk pil.
- Tanpa gaya buku tulis kotak-kotak, tanpa cahaya neon, tanpa bayangan tebal.

### Versi Android
- Rancangan memakai lebar 412 px dan harus tetap rapi di 360 px.
- Menu bawah berisi 4 tujuan. Tombol paling kecil 48 px.
- Bayar memakai layar penuh tanpa menu bawah, supaya fokus.
- Tombol Kembali menutup lembar dulu, baru pindah layar.
- Isi tidak tertutup baris status, papan ketik, atau garis gerak bawah.
- Daftar dikelompokkan dengan sudut luar besar dan sudut dalam kecil. Tombol berpasangan disatukan.
- Halaman publik punya susunan HP sendiri: korsel gambar, pemilih sabuk mendatar, dan menu bawah.
- Dibuat dengan Blade yang sama, dengan komponen terpisah untuk lebar di bawah 760 px. Dasbor web memakai menu samping.

### Gerak
Semua sudah bisa dicoba di demo. Kodenya ada di `layar/mesin.js` branch `demo-tampilan`.

| Tempat | Gerak | Lama |
|---|---|---|
| Rumah kas | Jendela menyala satu per satu dari Januari ke Desember | 70 ms per jendela |
| Ganti sabuk | Harimau baru membesar dengan pegas, pilihan sabuk melebar | 520 ms |
| Beranda | Riak sungai, lampu lamin, dan cahaya bulan bergerak pelan | Terus-menerus |
| Sisa waktu kode | Garis ombak berjalan | Terus-menerus |
| Bukti terkirim, ditolak, kode habis | Gambar muncul dengan pegas, lalu judul naik | 680 ms |
| Bagan struktur | Garis turun dari Guru Besar, cabang membuka ke bawah | 340 sampai 420 ms |
| Menu bawah HP | Penanda meluncur dari tab sebelumnya | 460 ms |
| Tombol | Mengecil sedikit saat ditekan | 250 ms |

Pegas hanya untuk posisi dan ukuran. Warna dan kejernihan tidak memantul. Semua gerak mati kalau perangkat meminta gerak dikurangi. Isi halaman tidak menunggu digulir untuk muncul.

### Yang harus ikut diubah
`docs/design-tokens.md`, aturan tampilan di `CLAUDE.md`, token di `resources/css/app.css`, dan `tests/Browser/tokens.js`. Kalau tidak, Claude Code akan mengembalikan tampilan ke gaya lama karena aturan lama melarang gradien dan warna baru.

## 10. Kebutuhan nonfungsi

- **Keamanan:** bcrypt, batas login 5 kali per menit, jenis unggahan dibaca dari isinya, folder unggahan tidak bisa menjalankan PHP.
- **Kecepatan:** halaman publik di bawah 2 detik pada 3G. Ilustrasi berupa SVG kecil, foto berupa WebP.
- **Keandalan:** cadangan harian disimpan 30 hari. Pemulihan wajib diuji sebelum menerima uang sungguhan.
- **Aksesibilitas:** kontras teks minimal 4,5 banding 1, target 7 banding 1 untuk teks isi, bisa dipakai dengan papan ketik, gerak mati bila perangkat meminta.
- **Stack:** Laravel 13, Blade, Tailwind, Alpine.js, MySQL 8, Filament v5, Playwright. Akses publik lewat Cloudflare Tunnel.

### Hosting di server mimi
Biaya tambahan per bulan mendekati nol, karena mimi sudah menyala 24 jam.

| Pos | Perkiraan | Catatan |
|---|---|---|
| Laravel, MySQL, Cloudflare Tunnel | Rp0 | Tunnel memakai paket gratis |
| Domain `.my.id` atau `.web.id` | Puluhan ribu rupiah setahun | Tahun pertama sering promo. Cek harga perpanjangan sebelum beli |
| Domain `.id` | Sekitar Rp250 ribu setahun | Harga normal Hostinger, dicek 22 Desember 2026 |
| Listrik mimi | Sekitar Rp21 ribu sebulan | Hitungan kalau rata-rata 20 watt dengan tarif Rp1.444,70 per kWh. Belum diukur, dan sudah dibayar dengan atau tanpa web ini |

Syarat sebelum tayang dengan uang sungguhan:
1. Container sendiri, tidak bercampur dengan Immich atau eksperimen lain.
2. **Cadangan harus keluar dari mimi**, misalnya ke Google Drive dalam bentuk terenkripsi. Cadangan di mesin yang sama ikut hilang kalau SSD rusak.
3. Router ikut dilindungi UPS. Mimi tahan sekitar 4 jam, tetapi web tetap mati kalau router mati.
4. Uptime Kuma memantau web dan memberi tahu kalau mati.
5. Panel `/admin` diberi lapisan tambahan, misalnya Cloudflare Access.

### Demo dan aplikasi asli
| | Demo | Aplikasi asli |
|---|---|---|
| Tempat | GitHub Pages | Server mimi lewat Cloudflare Tunnel |
| Isi | HTML dan JavaScript statis. Publik memakai isi AD/ART, portal memakai contoh | Laravel dan MySQL |
| Guna | Ditunjukkan ke pengurus | Dipakai anggota |

GitHub Pages tidak bisa menjalankan PHP dan MySQL. Data anggota, bukti transfer, QRIS, dan nomor kantong tidak boleh masuk demo atau repo, karena repo ini publik.

## 11. Ukuran berhasil dan titik uji

| Ukuran | Target |
|---|---|
| Tagihan ganda setelah job diulang | 0 |
| Selisih catatan dan saldo kantong | Rp0 |
| Tagihan yang diterbitkan manual, di luar menambal bulan terlewat | 0 |
| Warga percobaan yang berhasil membayar tanpa dibantu | 4 dari 5 orang |

Skenario uji wajib v4.0 bab 16 tetap berlaku, ditambah:

19. Pendaftar ditolak, NIA tidak terbit dan namanya tidak muncul di `/struktur`.
20. Anggota membuka dasbor, rumah kas dan materi tidak ada.
21. Kode kedaluwarsa saat halaman Bayar terbuka, nominal lama tidak lagi tampil.
22. Ambil kode pukul 23:50 tanggal 5 lalu dibiarkan habis, denda ke-1 masuk pada tanggal 7, bukan bulan depan (BR-25).
23. Unggah bukti tanggal 4 dan baru diperiksa tanggal 10, tidak ada denda (BR-24).
24. Kode habis setelah bukti diunggah, nominal di halaman verifikasi tetap ada (BR-26).
25. Server mati tanggal 1 sampai 3, tagihan terbit sendiri setelah menyala (BR-27).
26. Sepuluh pembayaran berkode dan satu pengeluaran, saldo seharusnya sama persis dengan kantong (BR-28).
27. `denda_aktif` mati, telat 4 bulan, tagihan tetap Rp5.000 (BR-31).
28. Setiap layar dicek di 360, 412, dan 1440 px dengan nama panjang dan data kosong.

## 12. Tiket kerja

| No | Tiket | Menunggu | Hasil yang bisa dicoba |
|---|---|---|---|
| T0 | **Selesai.** Demo statis untuk ditunjukkan ke pengurus | - | Tautan demo bisa dibuka dari HP |
| T1 | **Selesai.** Fitur 03 di branch `fitur-03-kas` | - | Tidak ada pekerjaan yang hanya ada di laptop |
| T1b | Pasang aplikasi di mimi, akses lewat Tailscale tanpa domain | T1 | Masuk, panel, dan tagihan berjalan di HP lewat Tailscale |
| T2 | Ganti token desain, CLAUDE.md, CSS, dan tes token | T1, desain disetujui | Halaman masuk dan daftar memakai tema baru |
| T3 | Tutup fitur 03: BR-27 dan BR-30, perbaiki isi seeder struktur, gabungkan ke `main` | T1 | Bulan bolong tertambal sendiri |
| T4 | Tolak pendaftar (B-18) | T1 | Pendaftar ditolak tanpa NIA |
| T5 | Komponen Rumah kas dan Harimau | T2 | Semua status tampil dengan data contoh |
| T6 | Fitur 04 denda, dengan sakelar mati | T3 | Simulasi 4 bulan berhenti di Rp8.000 |
| T7 | Fitur 05 bayar, web dan HP | T5, T6 | Satu pembayaran sampai bukti terkirim |
| T8 | Fitur 06 verifikasi dan buku kas | T7 | Bukti disetujui, jendela menyala, saldo cocok |
| T9 | Fitur 07 dasbor dan Profil saya | T5, T8 | Warga dan Anggota melihat isi berbeda |
| T10 | Pindah ke domain, uji pemulihan cadangan, uji coba 5 warga | T9, P1 sampai P3 | Siap menerima uang sungguhan |
| T11 | Beranda publik, profil, struktur | T2, T5 | Halaman publik bisa dibagikan |
| T12 | Fitur 08, 10, 12, lalu 13 | T10 | Dikerjakan satu per satu |

T3, T4, dan T5 bisa dikerjakan berdampingan. T11 boleh didahulukan kalau halaman publik lebih mendesak.

## 13. Kebuntuan dan jalan keluarnya

Prinsipnya: tidak ada tiket yang berhenti hanya karena menunggu jawaban pengurus. Yang belum pasti dibuat jadi pengaturan, dengan isi awal yang paling aman.

### 13.1 Yang sudah terjawab

| Kode | Pertanyaan | Jawaban | Dasar |
|---|---|---|---|
| K1 | Siapa yang membayar kas? | Mulai dari Warga saja. Bisa diubah lewat pengaturan tanpa mengubah kode (BR-30) | AD Pasal 20 menulis "setiap anggota", jadi tetap perlu disahkan pengurus (P1) |
| K2 | Denda sudah disepakati? | Dibangun, tetapi dimatikan dulu (BR-31) | Tidak ada di AD/ART. ART Pasal 17 membolehkan hal yang belum diatur ditetapkan pengurus lewat musyawarah, jadi AD tidak perlu diubah |
| K3 | Siapa pemegang kas? | Nur Hidayatullah. Hak `is_sekben` diberikan kepadanya | Halaman pengesahan menulis satu orang untuk Sekretaris/Bendahara. Sama dengan "Sekben" di PRD |
| K4 | Wilayah atau Cabang? | Tampilan memakai "Cabang", nama tabel `wilayah` tetap. Masa jabatan 5 tahun | AD Pasal 6 dan 8 |
| K5 | Slider foto diganti ilustrasi? | Ya. Tabel `hero_images` tidak dibuat | Desain disetujui Riyadi 22 Desember 2026 |
| K6 | Cara mencocokkan pembayaran | Kode unik untuk mencocokkan, Sekben tetap memutuskan | BR-9. Otomatisasi tetap fase 2 |

Seeder `StrukturSeeder` perlu disesuaikan: belum ada Ketua Perguruan, masih memakai "Ketua Wilayah", dan periodenya hanya 2026-2027.

### 13.2 Celah yang ditemukan saat memeriksa PRD v4.0

| No | Celah | Akibat kalau dibiarkan | Jalan keluar |
|---|---|---|---|
| 1 | Job denda hanya jalan tanggal 6, dan melewati tagihan yang kodenya aktif | Orang yang mengambil kode pukul 23:50 tanggal 5 bebas denda sebulan penuh, dan bisa diulang tiap bulan | BR-25 |
| 2 | Laporan memakai Rp6.000, uang yang masuk Rp6.043 | Saldo kantong **tidak mungkin** sama dengan catatan, padahal BR-18 menuntut selisih nol | BR-28 |
| 3 | Pengeluaran dan donasi tidak punya tempat | Rekonsiliasi rusak sejak uang pertama dipakai. AD Pasal 21 dan 23 juga mewajibkan pencatatannya | BR-28 |
| 4 | Subsidi dicatat sebagai `tunai` | Uang yang tidak pernah ada tercatat masuk | BR-29 |
| 5 | Tidak ada aturan denda saat bukti sedang diperiksa | Warga kena denda karena Sekben terlambat memeriksa | BR-24 |
| 6 | Kode dilepas setelah 3 jam tanpa melihat bukti | Sekben memeriksa bukti yang nominal acuannya sudah kosong | BR-26 |
| 7 | Tagihan hanya terbit tanggal 1 | Server mati saat itu berarti bulan bolong sampai ada yang sadar | BR-27 |
| 8 | `kas:pengingat` mengirim notifikasi, tetapi salurannya tidak pernah ditentukan | Fitur tidak bisa dikerjakan | Versi 1: pengingat di dasbor, dan daftar penunggak untuk Sekben dengan tombol yang membuka WhatsApp berisi pesan siap kirim. Pengiriman otomatis menyusul |
| 9 | Pendaftar hanya mengisi nama, username, dan sandi | Pengurus tidak tahu siapa yang mendaftar dan tidak bisa menghubunginya | Tambah nomor WhatsApp (wajib) dan ranting (pilihan) di `/daftar`. Kolomnya sudah ada di database |
| 10 | Lupa sandi diarahkan ke pengurus, tanpa kontak | Orang buntu di halaman masuk | `settings.kontak_pengurus`, tampil di halaman masuk dan kaki halaman |
| 11 | Usia anggota mulai 14 tahun | UU 27/2022 tentang Pelindungan Data Pribadi mensyaratkan persetujuan orang tua atau wali untuk data anak | Centang "Orang tua atau wali saya mengizinkan" untuk yang di bawah 18 tahun, tanpa menyimpan tanggal lahir |

### 13.3 Yang tetap harus dijawab pengurus

Tidak menghambat pengerjaan. P1 sampai P3 harus selesai sebelum menerima uang sungguhan.

| Kode | Pertanyaan | Untuk siapa |
|---|---|---|
| P1 | Iuran untuk setiap anggota, atau Warga saja? | Musyawarah |
| P2 | Denda Rp1.000 per bulan, paling banyak Rp3.000, disetujui? | Musyawarah |
| P3 | Rekening mana yang dipakai? Usulan: kantong bersama Bendahara dan Ketua Perguruan, bukan rekening pribadi | Bendahara, Ketua |
| P4 | Siapa Ketua Cabang dan Ketua Ranting sekarang, dan kapan masa jabatan dimulai? | Sekretaris |
| P5 | Nama dan sabuk warga boleh tampil di halaman publik? | Sekretaris |
| P6 | Ilustrasi mandau, tombak, hanjuang, dan prosesi sudah sesuai? | Guru Besar |
| P7 | Nomor WhatsApp yang boleh ditampilkan | Sekretaris |

Belum masuk versi 1: chat grup, pencocokan otomatis, dan AI pembaca bukti.

## 14. Istilah

| Istilah | Arti |
|---|---|
| Anggota | Belum disahkan sebagai Warga |
| Warga | Sudah disahkan, punya nomor warga dan akses materi |
| Sekben Umum | Pemegang hak urusan kas |
| Kumpulan | Pengumpulan dana di luar kas bulanan |
| Rumah kas | Tampilan 12 jendela untuk status kas setahun |
| Kode unik | Dua angka terakhir pada nominal transfer |
| Pemutihan | Pembebasan denda oleh Sekben dengan alasan tercatat |
| Sakral | Seragam resmi perguruan |
