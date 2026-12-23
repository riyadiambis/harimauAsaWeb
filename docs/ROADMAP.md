# ROADMAP — Portal Harimau Asa

Buka file ini tiap mulai sesi kerja. Isinya urutan, ketergantungan, dan status tiap fitur.

**Status:** `belum` · `dikerjakan` · `selesai` · `perlu revisi`

---

## Urutan pengerjaan

| # | Fitur | File spek | Butuh | Status |
|---|---|---|---|---|
| 01 | Autentikasi & akun | `fitur/01-auth.md` | — | selesai |
| 02 | Anggota, tingkatan & struktur | `fitur/02-anggota-struktur.md` | 01 | selesai |
| 03 | Periode & penerbitan tagihan | `fitur/03-kas-periode.md` | 02 | selesai |
| 04 | Jendela bayar & denda otomatis | `fitur/04-kas-denda.md` | 03 | selesai, denda dimatikan sampai disahkan pengurus |
| 05 | Pembayaran (kode unik, QRIS, bukti) | `fitur/05-kas-pembayaran.md` | 04 | selesai |
| 06 | Verifikasi & audit log | `fitur/06-kas-verifikasi.md` | 05 | selesai |
| 07 | Dashboard anggota | `fitur/07-dashboard.md` | 06 | selesai |
| 08 | Kumpulan (dana insidental) | `fitur/08-kumpulan.md` | 06 | selesai |
| 09 | Halaman publik: profil & struktur | `fitur/09-publik-profil.md` | 02 | selesai |
| 10 | Konten: artikel & pengumuman | `fitur/10-konten.md` | 02 | selesai |
| 11 | Beranda, hero slider & galeri | `fitur/11-beranda-galeri.md` | 10 | dikerjakan: kabar dan galeri selesai, hero slider diganti pemandangan animasi |
| 12 | Laporan & rekonsiliasi | `fitur/12-laporan.md` | 06, 08 | selesai |
| 13 | LMS materi jurus | `fitur/13-lms.md` | 07 | selesai |

**Sistem sudah bisa dipakai sungguhan setelah 07.** Sisanya pengembangan, bukan prasyarat.

File spek ditulis menjelang fitur itu dikerjakan, bukan sekaligus di awal — supaya isinya mencerminkan keadaan kode saat itu, bukan tebakan dari jauh hari. Yang sudah ditulis: 01, 02, 03.

### Panel pengurus (23 Desember 2026)

Dikerjakan mengikuti PRD v5 bab 7 (BR-24 sampai BR-31). Yang membedakan dari ringkasan di bawah:

- `kas:terbitkan-tagihan` (00:05) dan `kas:terapkan-denda` (00:10) jalan **setiap hari**, `kas:lepas-kode` tiap 10 menit
- Siapa yang wajib iuran dan apakah denda berlaku **disalin ke periode** saat periode dibuat, sama seperti `nominal_dasar`
- Semua perubahan status pembayaran lewat `App\Support\Kas\Pembayaran`, saldo dihitung `App\Support\Kas\BukuKas`. Jangan menulis aturan uang di panel
- Metode pembayaran: `transfer`, `tunai`, `subsidi`
- Halaman baru: `/admin/verifikasi` dan `/admin/buku-kas` (Sekben, Guru Besar hanya membaca buku kas), `/admin/materi` dan `/admin/kategori-materi` (Guru Besar, Sekben, Admin), `/admin/pengaturan` dan `/admin/riwayat-perubahan` (Admin)

### Kas untuk Warga (23 Desember 2026)

`/kas` (rumah lamin, rincian, riwayat) dan `/kas/{tagihan}/bayar`. Kode bayar hanya lahir lewat POST, jadi memuat ulang halaman tidak mengunci nominal. Kode tidak diberikan selama QRIS dan nomor kantong belum diisi Admin. Bukti maksimal 4 MB, jadi `client_max_body_size` nginx dan `upload_max_filesize` PHP di server minimal 6 MB.

### Portal anggota, kumpulan, dan laporan (23 Desember 2026)

- `/dashboard` halaman pertama sesudah masuk, `/profil-saya` (nomor HP, nomor warga B-13, ranting sekali isi B-21), `/kumpulan`, `/materi`, `/menjadi-warga`
- Kumpulan memakai tabel `invoices` (`kumpulan_id`), jadi halaman bayar dan verifikasinya sama. Aturannya di `App\Support\Kas\PenerbitKumpulan`, tanpa denda
- **Persetujuan yang keliru dibatalkan Sekben**, alasannya wajib dan dibaca anggota. Status pembayaran `dibatalkan`, barisnya tetap ada (BR-8), tagihannya kembali `pending`
- `/admin/laporan` per triwulan (BR-23). Dana = isi kantong + tunai di tangan Sekben, harus selalu sama dengan `BukuKas`. Unduhan CSV memakai titik koma
- `/struktur` terbuka untuk umum beserta nama dan sabuk anggota aktif, diputuskan Riyadi. Bisa dimatikan Admin di Pengaturan (`daftar_anggota_publik`)
- `jabatan.user_id` boleh kosong. Pengurus tanpa akun memakai `nama_pemegang`, dan tanpa keduanya tampil "Belum diisi"

### Pelengkap PRD v5 (23 Desember 2026)

- `/daftar` meminta nomor WhatsApp (wajib), ranting (pilihan), dan persetujuan sendiri atau wali (`members.persetujuan`). Umur dan tanggal lahir tidak disimpan
- Kontak pengurus tampil di `/masuk`, `/daftar/selesai`, dan kaki halaman begitu diisi Admin
- Foto nota di buku kas, disk privat, `/buku-kas/nota/{id}`
- Halaman galat sendiri, `app.webmanifest`, dan gambar pratinjau tautan

### Pergantian ke data sungguhan

Urutannya penting, dan `akun-uji:hapus` menolak jalan kalau belum ada Admin sungguhan:

1. `php artisan akun:buat-pengurus namauser "Nama Lengkap" --admin` untuk Admin, lalu `--sekben --warga` untuk Sekben, dan seterusnya. Sandi sementaranya tampil sekali
2. Pengurus masuk, mengganti sandi, dan memasang kode dua langkah
3. `cadangkan-harimau` di host, lalu `php artisan akun-uji:hapus`. Tagihan, pembayaran, dan catatan kas milik akun uji ikut hilang
4. Isi Pengaturan: nomor WhatsApp pengurus, kantong, siapa yang wajib iuran
5. `pasang-midtrans sungguhan`

### Sebelum dibuka untuk umum

1. `php artisan akun-uji:acak-sandi` di server, bukan di laptop
2. `.env` server: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` alamat publik, `SESSION_SECURE_COOKIE=true`, `TRUSTED_PROXIES` berisi alamat host Tailscale
3. `php artisan storage:link`, ekstensi `gd` dan `exif`, batas unggah nginx dan PHP
4. Cadangan database harian menyala dan pernah dicoba dipulihkan

---

## Ringkasan tiap fitur

**01 — Autentikasi & akun.** Login pakai username (bukan email). Pendaftaran publik minta nama + username + kata sandi saja, masuk sebagai `pending` sampai disetujui. Reset kata sandi lewat sandi sementara dari Sekben Umum.

**02 — Anggota, tingkatan & struktur.** Tabel `members`, `wilayah`, `ranting`, `periode_kepengurusan`, `jabatan`, `riwayat_guru_besar`. Dua sumbu terpisah: tingkat keanggotaan (anggota/warga → penentu tagihan) dan hak akses (boolean: editor, guru besar, sekben, admin). Jabatan hierarkis dengan `parent_id` dan terikat periode.

**03 — Periode & penerbitan tagihan.** Periode kas per bulan. Job tanggal 1 pukul 00:05 menerbitkan tagihan untuk semua `warga` berstatus `aktif`. Idempoten.

**04 — Jendela bayar & denda otomatis.** Bebas denda tanggal 1–5. Job tanggal 6 menambah denda Rp1.000, maksimal 3 kali. Denda ditulis sebagai baris item baru, bukan mengubah nilai lama. Job melewati tagihan yang kode uniknya sedang aktif.

**05 — Pembayaran.** Anggota klik bayar → dapat kode unik 2 digit, berlaku 3 jam, membekukan nominal. Halaman bayar: QRIS statis, nominal dengan kode ditebalkan, nomor kantong Bank Jago + tombol salin, hitung mundur, unggah bukti.

**06 — Verifikasi & audit log.** Antrean Sekben Umum: bukti di kiri, data + flag peringatan di kanan. Setujui/Tolak dengan alasan. Semua keputusan masuk audit log.

**07 — Dashboard anggota.** Berbeda isi menurut tingkat. Warga: pita 12 bulan, tagihan kas aktif, LMS. Anggota: data diri, pengumuman internal, tagihan kumpulan. Keduanya menampilkan label jabatan & sabuk.

**08 — Kumpulan.** Pengumpulan dana insidental. Memakai ulang tabel `invoices` dengan `tipe = kumpulan`, sehingga alur pembayaran dan verifikasi sama persis dengan kas.

**09 — Halaman publik: profil & struktur.** `/profil` (About: sejarah, visi-misi, kolase foto, riwayat Guru Besar, tombol ke struktur) dan `/struktur` (bagan hierarki kepengurusan + daftar Warga + daftar Anggota).

**10 — Konten.** Artikel & pengumuman dalam satu tabel `posts`. Editor rich text dengan penyisipan gambar di tengah tulisan. Visibilitas publik/anggota.

**11 — Beranda, hero slider & galeri.** Carousel gambar otomatis tanpa teks overlay, section galeri di beranda, halaman `/galeri` dengan lightbox.

**12 — Laporan & rekonsiliasi.** Rekap per periode, daftar penunggak, ekspor CSV, halaman rekonsiliasi saldo kantong vs catatan sistem.

**13 — LMS materi jurus.** Khusus Warga. Pustaka video YouTube unlisted, tanpa progres. Kategori dikelola lewat tabel. Dikelola Guru Besar, Sekben Umum, dan Admin.

---

## Belum diputuskan

**Chat grup internal.** Ide: obrolan mirip WhatsApp untuk anggota yang sudah login. Belum masuk roadmap karena beban servernya perlu dipertimbangkan serius — chat realtime butuh koneksi persisten (WebSocket) yang jauh lebih berat daripada halaman biasa, dan mini PC rumahan akan terasa bebannya begitu banyak orang membuka aplikasi bersamaan. Alternatif ringan yang bisa dipertimbangkan nanti: papan diskusi (bukan realtime, cukup refresh biasa), atau tetap pakai WhatsApp untuk obrolan dan website untuk hal yang butuh catatan permanen. Diputuskan setelah 07 selesai dan beban server sesungguhnya terlihat.

---

## Kesepakatan yang berlaku lintas fitur

- Login pakai **username**, email opsional
- Yang kena kas bulanan: `tingkat_keanggotaan = warga` DAN `status = aktif`
- Anggota naik jadi Warga → mulai ditagih **bulan berikutnya**, bukan bulan berjalan
- `nia` **null selama pendaftar masih `pending`**, digenerate sistem saat pendaftarannya disetujui (B-1, B-12); `no_warga` hanya diberikan saat naik ke tingkat Warga (nomor pada kartu tanda warga)
- Hak akses berupa **boolean terpisah**, bukan satu kolom role
- Bagan struktur di mobile ditampilkan sebagai **daftar bertingkat yang bisa di-expand**, bukan pohon bergaris
