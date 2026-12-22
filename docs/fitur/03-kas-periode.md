# 03 — Periode kas & penerbitan tagihan

**Status:** selesai · **Butuh:** 02-anggota-struktur · **Berikutnya:** 04-kas-denda

Dokumen mandiri. Tempel file ini saja untuk mengerjakan fitur ini.

---

## Tujuan

Tagihan kas bulanan terbit sendiri tanggal 1 untuk setiap Warga aktif, tanpa Sekben menagih satu per satu. Fitur ini hanya menerbitkan tagihan. Denda dikerjakan di fitur 04, pembayaran di fitur 05.

## Batas fitur ini

Yang **tidak** dikerjakan di sini, walau kolomnya sudah dibuat:

- `kode_unik`, `kode_expired_at`, `nominal_bayar` (fitur 05)
- `invoice_items` bertipe `denda` (fitur 04)
- `kumpulan_id` dan `tipe = kumpulan` (fitur 08)
- Halaman anggota untuk melihat tagihannya sendiri (fitur 07)

Kolom-kolom itu dibuat sekarang karena satu tabel, tapi tidak diisi dan tidak ada logika yang membacanya.

---

## Perubahan pada fitur sebelumnya

Kolom `members.iuran_override` **dihapus**. Ia dibuat untuk memungkinkan satu orang punya nominal iuran berbeda dari yang lain, tapi keputusannya: iuran sama untuk semua Warga. Kalau ada yang kesulitan membayar, perguruan menyubsidi dari kas dengan menandai tagihannya lunas bermetode `tunai` disertai catatan, bukan dengan menurunkan nominalnya.

Alasannya bukan sekadar kesederhanaan. Kalau nominal bisa berbeda per orang, jumlah yang tercatat sistem tidak lagi bisa dihitung dari jumlah Warga dikali iuran, dan rekonsiliasi saldo kantong (BR-18) harus memperhitungkan pengecualian satu per satu.

Dihapus lewat migration baru, bukan dengan membuat ulang tabel.

---

## Tabel

```
settings
  setting_key      string, primary key   -- BUKAN `key`, itu reserved word MySQL
  value            json
  updated_at

periods                                  -- periode kas bulanan
  id
  bulan            tinyint unsigned      -- 1..12
  tahun            smallint unsigned
  nominal_dasar    integer unsigned      -- disalin dari settings saat dibuat (C-3)
  tanggal_buka     date
  tanggal_tutup    date
  status           enum(draft, aktif, ditutup), default draft
  timestamps
  unique (bulan, tahun)                  -- penjaga C-2 di level database

invoices
  id
  user_id          FK users
  tipe             enum(kas, kumpulan), default kas
  period_id        FK periods, nullable  -- terisi bila tipe = kas
  nominal_tagihan  integer unsigned      -- jumlah item, STABIL, dipakai laporan
  nominal_bayar    integer unsigned, nullable  -- fitur 05, biarkan null
  status           enum(pending, menunggu_verifikasi, lunas, dibatalkan),
                   default pending
  kode_unik        string, nullable            -- fitur 05
  kode_expired_at  datetime, nullable          -- fitur 05
  paid_at          datetime, nullable
  timestamps
  deleted_at
  unique (user_id, period_id)            -- penjaga idempotensi C-6
  index (status, kode_expired_at)

invoice_items
  id
  invoice_id       FK invoices
  tipe             enum(iuran, denda)
  deskripsi        string
  nominal          integer unsigned
  urutan_denda     tinyint unsigned, NOT NULL, default 0  -- 0 = iuran, 1..3 = denda (fitur 04)
  dihapuskan       boolean, default false      -- fitur 04
  alasan_penghapusan  string, nullable         -- fitur 04
  timestamps
  unique (invoice_id, tipe, urutan_denda)
```

Kolom `kumpulan_id` tidak dibuat sekarang. Ia ditambahkan lewat migration di fitur 08, bersama tabel `kumpulan` yang jadi tujuan foreign key-nya.

### Isi awal `settings`

| setting_key     | nilai awal | keterangan                                         |
| --------------- | ---------- | -------------------------------------------------- |
| `nominal_iuran` | 5000       | dipakai sebagai nilai awal `periods.nominal_dasar` |
| `tanggal_buka`  | 1          | tanggal jendela bayar dibuka                       |
| `tanggal_tutup` | 5          | tanggal terakhir bebas denda                       |

Nilai denda, batas denda, dan panjang jendela kode unik ditambahkan di fitur 04 dan 05. Jangan dibuat sekarang.

### Aturan hapus induk

| Yang dihapus                       | Akibat                              |
| ---------------------------------- | ----------------------------------- |
| `periods` yang masih punya invoice | ditolak (restrict)                  |
| `users` (permanen)                 | invoice-nya ikut terhapus (cascade) |
| `invoices`                         | soft delete, item-nya tetap ada     |

---

## Aturan

- **C-1** Periode kas dibuat **otomatis** oleh job tanggal 1, dan **boleh juga dibuat manual** oleh Sekben. Jalur manual diperlukan untuk menambal bulan yang terlewat, misalnya karena server mati saat tanggal 1. Tanpa jalur itu, bulan yang bolong tidak bisa diperbaiki lewat aplikasi
- **C-2** Hanya boleh ada satu periode per kombinasi bulan dan tahun. Dijaga unique index `(bulan, tahun)` di level database, bukan hanya di kode
- **C-3** `nominal_dasar` **disalin** dari `settings.nominal_iuran` saat periode dibuat, lalu tidak berubah lagi. Kalau iuran naik tahun depan, periode lama tetap menunjukkan nominal yang berlaku saat itu. Perhitungan dan laporan **selalu** membaca `periods.nominal_dasar`, tidak pernah membaca `settings` secara langsung
- **C-4** Yang kena tagihan kas bulanan: `tingkat_keanggotaan = warga` **DAN** `status = aktif` (BR-10). Tingkat `anggota` tidak pernah kena kas bulanan. Status `pending`, `non_aktif`, dan `alumni` juga tidak
- **C-5** Warga yang naik tingkat mulai ditagih **bulan berikutnya**, tidak pernah bulan berjalan, walau naiknya tanggal 1 (B-7). Penentunya `members.tanggal_naik_warga`, bukan `tanggal_gabung`
- **C-6** Job penerbitan wajib **idempoten** (BR-4). Dijalankan dua kali di hari yang sama menghasilkan keadaan akhir yang sama. Penjaganya unique index `(user_id, period_id)`, bukan hanya pemeriksaan di kode
- **C-7** Job memeriksa **siapa yang belum punya tagihan di periode itu**, bukan sekadar melewati periode yang sudah pernah diproses. Konsekuensinya: Warga baru yang muncul setelah periode terbit akan ditambal pada eksekusi berikutnya, bukan terlewat sampai bulan depan
- **C-8** Job boleh dijalankan kapan saja, termasuk di tengah bulan. Kalau dijalankan tanggal 20 dan periode bulan itu belum ada, ia membuat periode bulan berjalan seolah tanggal 1, dengan `tanggal_buka` dan `tanggal_tutup` tetap dihitung dari tanggal 1. Ini yang memungkinkan bulan bolong ditambal
- **C-9** Anggota yang **berubah status setelah tagihannya terbit** tetap punya tagihan itu. Jadi alumni tanggal 10 Agustus tidak menghapus tagihan Agustus yang terbit tanggal 1. Alasannya: ia memang anggota aktif selama sebagian bulan itu, dan pembatalan otomatis berarti mengubah status seseorang diam-diam menghapus kewajiban yang sudah tercatat tanpa keputusan sadar siapa pun. Kalau memang perlu dibebaskan, itu pemutihan oleh Sekben dengan alasan tercatat (fitur 04)
- **C-10** `nominal_tagihan` **tidak pernah diisi langsung**. Ia selalu hasil hitung ulang dari jumlah `invoice_items` yang tidak `dihapuskan` (BR-1). Penerbitan membuat satu item bertipe `iuran` bernominal `periods.nominal_dasar`, lalu `nominal_tagihan` mengikuti
- **C-11** Arti tiga status periode:
    - `draft` — periode sudah dibuat tapi tagihannya belum diterbitkan. Masih boleh disunting dan dihapus
    - `aktif` — tagihan sudah diterbitkan. `nominal_dasar` tidak boleh diubah lagi, periode tidak boleh dihapus
    - `ditutup` — periode selesai, ditandai manual oleh Sekben. Tidak ada tagihan baru yang boleh terbit ke periode ini
- **C-12** Yang berhak mengelola periode kas: **`is_sekben` saja**. Guru Besar tidak, kecuali ia juga memegang `is_sekben`. Ini turunan PRD bagian 5.2 yang menyebut seluruh urusan kas ada pada Sekben Umum, dan sejalan dengan pola B-2 yang memisahkan wewenang keilmuan dari wewenang kas
- **C-13** Tagihan tidak pernah dihapus permanen. Soft delete (BR-8)
- **C-14** Semua perintah terjadwal harus bisa dijalankan manual dengan aman untuk uji coba. Menjalankannya di komputer pengembangan tidak boleh butuh langkah khusus
- **C-15** Penerbitan tagihan, pembuatan periode, dan perubahan status periode wajib menulis audit log (BR-17). Pelaku diisi `null` bila berasal dari job terjadwal, bukan dari orang

---

## Job terjadwal

```
kas:terbitkan-tagihan     Setiap hari, 00:05 WITA (BR-27)
```

Yang dikerjakan, berurutan:

1. Cari periode untuk bulan berjalan. Kalau belum ada, buat dengan `nominal_dasar` disalin dari `settings` (C-3)
2. Kumpulkan semua Warga aktif yang memenuhi C-4 dan C-5
3. Buat tagihan untuk yang **belum punya** tagihan di periode itu (C-7)
4. Tiap tagihan berisi satu item `iuran` bernominal `periods.nominal_dasar`
5. Tandai periode `aktif`

Jadwalnya wajib menyebut zona waktu eksplisit (`->timezone('Asia/Makassar')`), tidak boleh bergantung pada nilai bawaan konfigurasi.

---

## Halaman pengelola

**`/admin/periode`** — daftar periode kas dengan bulan, tahun, nominal dasar, jumlah tagihan, jumlah lunas, status. Aksi: buat periode manual, ubah nominal dasar (hanya saat `draft`), tutup periode, terbitkan tagihan untuk periode ini.

**`/admin/tagihan`** — daftar tagihan dengan filter periode, status, ranting. Baca saja di fitur ini. Aksi verifikasi dan pemutihan menyusul di fitur 04 dan 06.

Panel pengelola boleh memakai Filament dan tidak wajib mengikuti `design-tokens.md`.

---

## Data awal (seeder)

`PengaturanSeeder` mengisi tiga baris `settings` di atas.

Jangan membuat seeder yang menerbitkan tagihan. Tagihan harus lahir dari job, supaya jalur yang diuji adalah jalur yang sungguh dipakai.

Semua seeder aman dijalankan ulang tanpa `migrate:fresh`, dan tidak meninggalkan baris audit.

---

## Kriteria selesai

- [x] Migration `settings`, `periods`, `invoices`, `invoice_items` dengan foreign key dan index yang benar
- [x] Migration penghapusan `members.iuran_override`
- [x] Model + relasi: `Period hasMany Invoice`, `Invoice belongsTo Period/User`, `Invoice hasMany InvoiceItem`
- [x] `nominal_tagihan` dihitung ulang dari item, tidak pernah diisi langsung (C-10)
- [x] Perintah `kas:terbitkan-tagihan` berfungsi dan idempoten
- [x] Jadwal terdaftar dengan zona waktu eksplisit
- [x] Policy sesuai C-12
- [x] Audit log sesuai C-15
- [x] Panel periode dan daftar tagihan
- [x] `PengaturanSeeder`

## Skenario uji

1. Job dijalankan dua kali di hari yang sama → tidak ada tagihan ganda, jumlah baris sama persis
2. Job dijalankan saat belum ada periode bulan itu → periode terbentuk, `nominal_dasar` sama dengan `settings.nominal_iuran`
3. Anggota tingkat `anggota` → tidak muncul di penerbitan
4. Warga berstatus `pending`, `non_aktif`, atau `alumni` → tidak muncul di penerbitan
5. Warga naik tingkat tanggal 1 Agustus → tidak kena tagihan Agustus, kena tagihan September
6. Warga naik tingkat tanggal 15 Agustus → sama, tidak kena Agustus, kena September
7. Periode September sudah terbit, lalu ada Warga baru → job berikutnya menambal dia ke periode September yang sudah ada, tanpa menyentuh tagihan yang sudah lunas
8. Warga jadi alumni tanggal 10, tagihan bulan itu sudah terbit tanggal 1 → tagihannya tetap ada dan tetap berstatus `pending`
9. `settings.nominal_iuran` diubah dari 5000 ke 7000 → periode lama tetap 5000, periode baru 7000
10. Nominal dasar periode berstatus `aktif` dicoba diubah → ditolak
11. Periode yang masih punya tagihan dicoba dihapus → ditolak dengan pesan yang bisa dibaca pengurus
12. Guru Besar tanpa `is_sekben` membuka `/admin/periode` → ditolak
13. Job dijalankan tanggal 20 tanpa periode bulan itu → periode terbentuk dengan `tanggal_buka` dan `tanggal_tutup` tetap dihitung dari tanggal 1
14. Semua penerbitan → muncul di audit log dengan pelaku `null` saat berasal dari job
