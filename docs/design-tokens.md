# Design tokens - Portal Harimau Asa

Sumber kebenaran tampilan. Baca sebelum menyentuh view, komponen, atau CSS.

Menggantikan gaya soft minimalism sejak 22 Desember 2026. Gagasan lengkap ada di PRD v5 bab 9. Contoh rupa semua halaman: https://riyadiambis.github.io/harimauAsaWeb/ (branch `demo-tampilan`).

**Gagasan:** malam latihan di tepi sungai, dengan lamin yang lampunya menyala. Dua tanda pengenal: **rumah kas** (12 jendela, menggantikan pita 12 bulan) dan **harimau yang tumbuh** sesuai sabuk.

---

## Warna

Nilainya didefinisikan sekali di `@theme` pada `resources/css/app.css`.

| Token | Nilai | Dipakai untuk |
|---|---|---|
| `canvas` | #edf1fb | Latar halaman, isi kolom formulir |
| `surface` | #ffffff | Kartu dan lembar, teks di latar gelap |
| `surface-alt` | #dbe4f8 | Tombol lembut, kartu sekunder |
| `line` | #c5d1ee | Garis pemisah |
| `line-kontrol` | #7587b5 | Border kolom formulir |
| `ink` | #14214a | Teks utama |
| `ink-muted` | #2f3b60 | Keterangan |
| `brand` | #1d3576 | Tautan |
| `dalam`, `malam`, `nila` | #0b1438, #0d1840, #12214f | Kaki halaman, menu, panel gelap |
| `panel`, `panel-aktif` | #1a2d66, #34539f | Tombol di latar gelap |
| `awan` | #eef2ff | Keterangan di latar gelap |
| `action`, `action-hover` | #f2913d, #ffa65a | Tombol utama, pilihan aktif |
| `lampu`, `senja`, `persik` | #ffc061, #ffb877, #ffd0a3 | Yang menyala, kartu hangat |
| `state-paid`, `state-wait`, `state-late` | #14563a, #23408c, #8b1d16 | Lunas, diperiksa, telat atau galat |
| `sabuk-*` | enam warna | Hanya untuk menggambarkan sabuk |

Status selalu memakai tulisan, tidak hanya warna. Kontras teks minimal 4,5 banding 1, target 7 banding 1 untuk teks isi.

---

## Tipografi

| Token | Ukuran | Font |
|---|---|---|
| `text-sampul` | 48 sampai 82px, 700 | Gabarito |
| `text-judul-halaman` | 36px, 700 | Gabarito |
| `text-judul-bagian` | 30 sampai 48px, 700 | Gabarito |
| `text-judul-kartu` | 22px, 700 | Plus Jakarta Sans |
| `text-isi` | 17px, 500 | Plus Jakarta Sans |
| `text-label` | 16px, 500 atau 600 | Plus Jakarta Sans |

**Tidak ada teks di bawah 16px.** Jarak baris judul paling rapat 1,12. Judul memakai sentence case.

---

## Bentuk dan tata letak

- Lebar isi maksimal 1240px, padding halaman 20px di HP dan 40px di komputer
- Radius: lembar 40px, kartu 28px, kontrol 16px, tombol berbentuk pil
- Bentuk sengaja dikontraskan (misalnya kartu waktu latihan). Jangan disamakan semua
- Tanpa bayangan pada kartu. Kedalaman dibuat dari beda warna
- Kolom formulir tinggi 56px, target sentuh minimal 48px

### HP (di bawah 768px)
- Dirancang untuk 412px dan harus rapi di 360px
- Isi naik sebagai lembar di atas pemandangan. Menu bawah melayang
- Bagan struktur jadi daftar menjorok yang bisa dibuka dan ditutup

---

## Gerak

Pegas `ease-pegas` untuk posisi dan ukuran. Warna dan kejernihan lurus. Semua mati saat `prefers-reduced-motion`. Isi halaman tidak boleh menunggu digulir untuk muncul. Daftar lengkap di PRD v5 bab 9.

---

Kodenya di `resources/js/gerak.js` (sekali jalan, Web Animations API) dan kelas `.gerak` di `app.css` (kunang-kunang, napas harimau, ombak waktu kode). Pindah halaman memakai `@view-transition`, tanpa JavaScript. Hanya transform dan opacity, tanpa pustaka tambahan.

### Latar dan warna

Jangan menumpuk kartu putih di latar polos. Beranda berjalan dari malam ke senja: nila, senja, canvas, brand, canvas, persik, jingga, disambung `<x-tepi>`. Latar terang memakai `.riak`, kecuali formulir. Kepala halaman publik memakai pemandangan `lembah-kosong.svg` opacity 45%.

Menu bawah HP di halaman publik (`<x-menu-publik>`) wajib memuat semua tujuan yang ada di menu atas komputer.

### Pertarungan di beranda

`resources/js/pertarungan.js`. Pose kunci ada di bagian atas berkas, urutan jurus di `ALUR`. Dua pesilat harus selalu berakhir dengan saling hormat. Suara dibuat Web Audio, **menyala sendiri** (atau pada klik pertama bila browser menahannya), pilihan mematikannya diingat, dan berhenti saat pemandangan tidak terlihat. Selalu sediakan tombol jeda. Saat `prefers-reduced-motion`, pesilat diam dan tombolnya bertulisan "Putar animasi".

---

## Gambar

Ada di `public/gambar`. Ilustrasi dibuat dengan Gemini, logo resmi dari AD/ART dan tidak digambar ulang. Gambar hiasan memakai `alt=""`.

---

## Larangan

1. Warna di luar token
2. Teks putih di atas jingga
3. Teks di bawah 16px
4. Judul berhuruf besar di tiap kata
5. Teks pengisi di halaman yang mau ditinjau
6. Kode angka, kode bentuk, dan isi sumpah warga di halaman mana pun

---

## Verifikasi (wajib setelah mengubah tampilan)

`npx playwright test` memeriksa 1440px dan 390px: warna di luar token, teks di bawah 16px, kontras, elemen keluar layar, dan target sentuh.
