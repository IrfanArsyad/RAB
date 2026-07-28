# task.md — ERP Kontraktor & Interior

> **Dokumen kendali proyek.** Sumber kebenaran untuk *apa yang dibangun*, *kenapa*, dan *sudah sampai mana*.
> Wajib ikut diperbarui pada setiap perubahan kode. Aturan pembaruan ada di [§9](#9-aturan-pemeliharaan-dokumen-ini).

| | |
|---|---|
| **Nama aplikasi** | ERP |
| **Domain** | Kontraktor & desain interior (proyek berbasis RAB) |
| **Stack** | PHP 8.3 · Laravel 13 · Inertia 2 · Vue 3 + TS · Tailwind 4 · PostgreSQL · nwidart/laravel-modules |
| **Arsitektur** | Modular monolith, Controller → Action/Service → Repository (detail di [§4](#4-aturan-arsitektur)) |
| **Database** | `rab` (PostgreSQL) · database test: `erp_test` |
| **Terakhir diperbarui** | 2026-07-28 · gabung branch `iki` & `arkan`, perbaikan penomoran kode |

---

## 1. Masalah yang diselesaikan

Kontraktor interior mengerjakan proyek satu per satu, dan tiap proyek punya siklus panjang: penawaran → kontrak → pelaksanaan bertahap → penagihan termin → pelunasan → retensi. Tanpa sistem, tiga hal ini yang paling sering bocor:

1. **Penawaran (RAB) dibuat manual di spreadsheet.** Harga satuan tidak konsisten antar proyek, revisi menimpa versi lama, dan tidak ada jejak siapa mengubah apa.
2. **Penagihan tidak terkait progres.** Termin ditagih berdasarkan ingatan, bukan berdasarkan progres fisik yang tercatat. Retensi sering lupa ditagih.
3. **Untung-rugi per proyek tidak terlihat sampai proyek selesai.** Biaya aktual (material, upah, subkon) tidak pernah diadu dengan anggaran saat proyek masih berjalan.

ERP ini menutup ketiganya: RAB terstruktur dan berversi, penagihan terikat progres dan kontrak, serta biaya aktual dibandingkan anggaran secara berjalan.

---

## 2. Glosarium domain

Istilah di bawah dipakai persis seperti ini di kode, UI, dan dokumen. Jangan diterjemahkan atau disingkat sendiri.

| Istilah | Arti | Catatan teknis |
|---|---|---|
| **RAB** | Rencana Anggaran Biaya — rincian biaya yang **diajukan ke klien**. Struktur berjenjang: kategori (I, II, III) → sub-kelompok (A, B, C) → item pekerjaan. | Sudah ada sebagai modul `Invoice`, akan dilebur ke modul `Sales` |
| **RAP** | Rencana Anggaran Pelaksanaan — anggaran biaya **internal**. Selisih RAB − RAP = margin rencana. | Belum ada, fase 2 |
| **AHSP** | Analisa Harga Satuan Pekerjaan — rincian pembentuk harga satu item: koefisien × harga dasar upah, bahan, dan alat. | Menjadikan harga satuan hasil hitung, bukan angka ketikan |
| **BoQ** | Bill of Quantity — daftar volume pekerjaan. Dalam sistem ini identik dengan isi RAB. | |
| **SPK** | Surat Perintah Kerja — perintah kerja ke mandor/subkontraktor. | Fase 3 |
| **Termin** | Tahap penagihan. Bisa berbasis persentase progres atau milestone tanggal. | Menentukan kapan invoice boleh terbit |
| **Retensi** | Bagian nilai kontrak yang ditahan klien (lazim 5%) sampai masa pemeliharaan selesai. | Piutang yang jatuh temponya menyusul |
| **Opname** | Pengukuran progres fisik di lapangan, jadi dasar penagihan termin. | Fase 3 |
| **Addendum / CCO** | Perubahan lingkup kerja yang mengubah nilai kontrak. | Wajib berversi, tidak boleh menimpa kontrak asal |
| **Masa pemeliharaan** | Periode setelah serah terima; cacat masih tanggung jawab kontraktor. | Pemicu pencairan retensi |
| **COA** | Chart of Accounts — bagan akun. | Fondasi modul Akuntansi |
| **Job costing** | Pembebanan biaya ke proyek tertentu, supaya laba-rugi per proyek terlihat. | Setiap transaksi biaya wajib punya `project_id` |

---

## 3. Alur dokumen inti

Tiap panah berarti dokumen sebelumnya menjadi **acuan** dokumen berikutnya — nilai tidak diketik ulang.

```
Prospek
  └─> Penawaran / RAB  ──(disetujui)──>  Kontrak  ──> Termin (jadwal tagih)
                                            │
                                            ├─> Invoice termin ──> Pembayaran ──> Pelunasan
                                            │                          │
                                            │                          └─> Jurnal (otomatis)
                                            ├─> Addendum/CCO (revisi nilai kontrak)
                                            └─> Retensi ──> Invoice retensi (setelah masa pemeliharaan)
```

Aturan yang mengikat alur ini:

- Invoice **tidak boleh** melebihi nilai kontrak dikurangi yang sudah ditagih.
- Total termin harus 100% dari nilai kontrak (retensi dihitung terpisah).
- Dokumen yang sudah diposting ke jurnal **tidak boleh diubah** — hanya bisa dibatalkan dengan jurnal balik.
- Setiap dokumen menyimpan jejak siapa membuat, menyetujui, dan membatalkan.

---

## 4. Aturan arsitektur

Penjelasan lengkap dan alasannya ada di [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md). Ringkasan yang wajib dipatuhi:

### 4.1 Lapisan

```
HTTP Request
   ↓  FormRequest      validasi bentuk & izin
   ↓  DTO              objek readonly, dibuat dari FormRequest
   ↓  Controller       tipis: terima → panggil Action/Service → kembalikan Response
   ↓  Action           SATU operasi tulis, transaksional (CreateInvoice, PostJournal)
   ↓  Service          orkestrasi & query kompleks lintas entity
   ↓  Repository       satu-satunya tempat query Eloquent
   ↓  Model            data + relasi + cast; TANPA aturan bisnis lintas entity
   ↓  Event            efek samping: posting jurnal, notifikasi, audit
```

**Master data vs dokumen bisnis.** Entitas master (Customer, Item, Satuan, …) tidak punya aturan bisnis pada operasi tulisnya, jadi Controller boleh langsung memakai Repository tanpa Action. **Action wajib** untuk dokumen bisnis — apa pun yang punya status, alur persetujuan, perhitungan, atau efek samping.

### 4.2 Larangan keras

| Larangan | Alasan |
|---|---|
| Query Eloquent di Controller atau komponen Vue | Menyulitkan pengujian dan menyebarkan aturan data |
| Aturan bisnis di Model atau Blade/Vue | Aturan harus satu tempat, bisa diuji tanpa HTTP |
| Modul A meng-query Model milik modul B langsung | Pakai Service/contract publik modul B atau event |
| Angka uang bertipe `float` di perhitungan final | Pembulatan menyimpang; lihat [ADR-002](#adr-002--representasi-uang) |
| Menghitung total di frontend lalu menyimpannya | Frontend hanya cermin; server tetap yang berwenang |
| Menambah library UI pihak ketiga | UI library sendiri di `resources/js/components/ui/` |
| Mengubah DB/migrasi/seeder tanpa konfirmasi pemilik proyek | Data produksi |

### 4.3 Struktur direktori modul

```
modules/{Modul}/
├── App/
│   ├── Actions/            satu file = satu operasi tulis
│   ├── DTO/                readonly, ::fromRequest()
│   ├── Enums/              status dokumen, tipe, dsb.
│   ├── Events/             domain event
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Requests/
│   │   └── Resources/      bentuk output
│   ├── Listeners/
│   ├── Models/
│   ├── Policies/
│   ├── Repositories/
│   └── Services/
├── Config/menu.php         didaftarkan lewat `php artisan module:sync`
├── Resources/              halaman & komponen Vue
├── Routes/{web,api}.php
└── assets/css/{slug}.css
```

---

## 5. Peta modul

Legenda status: ✅ selesai · 🚧 dikerjakan · 📋 direncanakan · 💤 backlog

### Fase 1 — fondasi transaksi *(sedang berjalan)*

| Modul | Status | Isi |
|---|---|---|
| **Core / AccessControl** | ✅ | User, Role, Module tree, permission dari DB |
| **Activity** | ✅ | AdminLog, SystemLog |
| **Auth** | ✅ | Login, reset password, verifikasi email |
| **General** | ✅ | Dashboard, Notification, Profile, Setting |
| **Invoice (RAB)** | ✅ | RAB berjenjang, diskon, PPN, cetak A4 — akan dilebur ke `Sales` |
| **MasterData** | 🚧 | ✅ Customer, Supplier (pemasok/subkon/mandor), Satuan, Kategori Item, Item (bahan/upah/alat/pekerjaan) · 📋 Pajak & COA menyusul bersama modul Accounting |
| **Sales** | 📋 | Penawaran/RAB → Kontrak → Termin → Invoice → Pembayaran → AR |
| **Accounting** | 📋 | Jurnal umum, buku besar, kas & bank, posting otomatis, laporan keuangan |

### Fase 2 — pengadaan & biaya

| Modul | Status | Isi |
|---|---|---|
| **Purchasing** | 💤 | PR → PO → Penerimaan Barang → Invoice Supplier → AP |
| **Inventory** | 💤 | Kartu stok, mutasi, stock opname, multi-gudang |
| **AHSP** | 💤 | Analisa harga satuan; harga RAB jadi hasil hitung |
| **RAP & Job Costing** | 💤 | Anggaran pelaksanaan, biaya aktual vs anggaran per proyek |

### Fase 3 — operasional lapangan

| Modul | Status | Isi |
|---|---|---|
| **Project** | 💤 | Master proyek, tim, jadwal, dokumen |
| **Opname & Progress** | 💤 | Pengukuran progres fisik, dasar penagihan termin |
| **Subkontraktor** | 💤 | SPK, termin subkon, retensi subkon |
| **Reporting** | 💤 | Laba-rugi per proyek, aging AR/AP, arus kas |

---

## 6. Status saat ini

### Sudah jalan

- Kerangka modular (nwidart) dengan resolver Inertia `modul::halaman` dan CSS per modul.
- Permission 100% dari DB: `module_groups` → `modules` (tree), Role menyimpan izin sebagai jsonb.
- **Modul Invoice/RAB**: struktur berjenjang tak terbatas (kategori → sub-kelompok → item), penomoran otomatis I/A/1, subtotal berjenjang, diskon (nominal/persen), PPN, halaman cetak A4.
- **Modul MasterData**: Customer, Supplier, Satuan, Kategori Item, dan Item — CRUD penuh dengan izin terpisah per entitas, filter, dan seeder data awal (21 satuan konstruksi + 8 kategori pekerjaan).
- **Aritmetika uang berbasis string** (`app/Support/Money.php`, BCMath) sesuai ADR-002.
- Pengujian **hijau seluruhnya**: Pest 66 test (192 assertion), Vitest 27 test.
- Larastan turun dari 64 ke 49 error setelah trait `Searchable`/`Sortable` dibereskan.

### Utang teknis yang harus dibereskan

| # | Masalah | Dampak | Prioritas |
|---|---|---|---|
| UT-1 | Modul **Invoice** masih memakai `float` untuk uang; ADR-002 sudah diputuskan dan diterapkan di MasterData, tapi Invoice belum dikonversi | Selisih pembulatan pada nilai besar; dua konvensi uang hidup berdampingan | **Tinggi** |
| UT-2 | Invoice menyimpan nama klien sebagai teks bebas, belum menunjuk `customers` | Tidak bisa dipakai untuk AR dan laporan per pelanggan | Tinggi |
| UT-3 | Baris RAB menyimpan uraian sebagai teks bebas, belum menunjuk `items` | Harga satuan tidak konsisten antar proyek | Tinggi |
| UT-4 | Belum ada Action/DTO — logika tulis masih di Service/Controller | Melanggar [§4.1](#41-lapisan), menyulitkan reuse | Sedang |
| UT-5 | `phpunit.xml` menunjuk sqlite `:memory:` padahal produksi PostgreSQL dan driver sqlite tidak terpasang | Test harus dijalankan dengan env override manual | Sedang |
| UT-6 | `app/Http/Requests/ProfileUpdateRequest.php` tidak dipakai — `ProfileController::update()` memvalidasi inline dengan aturan berbeda (butuh `username`) | Dua sumber aturan yang bisa berbeda diam-diam | Rendah |
| UT-7 | Larastan menyisakan 49 error di kode inti | Analisa statis belum bisa dijadikan gerbang CI | Rendah |
| UT-8 | Kode otomatis dibuat saat form dibuka, bukan saat disimpan, dan kolomnya hanya `readonly` di UI | Dua orang yang membuka form bersamaan dapat kode sama; yang menyimpan belakangan kena error unique. Server juga masih menerima `code` kiriman klien apa adanya | Sedang |
| UT-9 | Auto-code hanya dipasang di Pelanggan, Pemasok, dan Item — Satuan & Kategori Item masih manual | Perilaku form tidak seragam. Perlu diputuskan: seragamkan, atau tegaskan bahwa kode Satuan/Kategori memang bermakna (`m2`, `STRUKTUR`) sehingga sengaja manual | Rendah |

---

## 7. Backlog kerja

### 7.1 Sekarang — fondasi & identitas *(selesai 2026-07-27)*

- [x] Ganti seluruh identitas `LaraCorz` menjadi `ERP`
- [x] Tulis `task.md` sebagai dokumen kendali proyek
- [x] Tulis aturan arsitektur ERP di `docs/ARCHITECTURE.md`
- [x] Buat skill `.claude/skills/` supaya pengerjaan konsisten
- [x] Perbaiki `usePermission` yang membuat semua tombol aksi hilang setelah login
- [x] Perbaiki `SettingService::get()` yang gagal membaca key ber-titik
- [x] Hijaukan suite pengujian: `TrackLastActivity` tahan model setengah hydrate, `UserFactory` memuat ulang model & menghasilkan username yang lolos `alpha_dash`, test bawaan Breeze disesuaikan dengan aturan aplikasi
- [x] Database test dipindah ke `erp_test`
- [x] Perbaiki `DropdownMenu` yang terpotong ancestor ber-overflow (teleport ke `body` + posisi fixed)
- [x] Tema default disetel ke light; opsi `system` tetap tersedia lewat ThemeToggle
- [x] `search_path` PostgreSQL dan host/HTTPS dev server Vite dapat diatur lewat env

### 7.2 Modul MasterData *(inti selesai 2026-07-27)*

- [x] ADR-002 diputuskan: `decimal` di DB + BCMath di server + string ke frontend
- [x] `app/Support/Money.php` — aritmetika uang berbasis string, 9 test unit
- [x] Tabel & CRUD `customers` (kode, nama, jenis badan, NPWP, alamat, kontak, termin default)
- [x] Tabel & CRUD `suppliers` (pemasok, subkontraktor, mandor + data rekening)
- [x] Tabel & CRUD `units` (satuan)
- [x] Tabel & CRUD `item_categories`
- [x] Tabel & CRUD `items` dengan tipe: bahan, upah, alat, pekerjaan
- [x] Seeder data awal: 21 satuan konstruksi + 8 kategori pekerjaan
- [x] Test Pest per entitas: izin, CRUD, validasi, unik, soft delete, proteksi hapus saat dipakai
- [ ] Tabel & CRUD `taxes` (PPN 11%, PPh final konstruksi) — bersama modul Accounting
- [ ] Tabel & CRUD `accounts` (COA) dengan tipe akun dan level — bersama modul Accounting
- [ ] Pindahkan daftar satuan yang masih di-hardcode di `InvoiceController::units()` agar membaca tabel `units`
- [ ] Konversi uang modul Invoice ke `Money`/string (menutup UT-1)

### 7.3 Berikutnya — modul Sales

- [ ] Lebur modul `Invoice` menjadi `Sales/Quotation` dengan tetap mempertahankan struktur RAB berjenjang
- [ ] Sambungkan RAB ke `customers` dan `items` (menutup UT-2 dan UT-3)
- [ ] Versi & revisi penawaran (revisi tidak menimpa versi lama)
- [ ] Status dokumen: draft → diajukan → disetujui → ditolak → kedaluwarsa
- [ ] Kontrak: nilai, termin, retensi, masa pemeliharaan
- [ ] Invoice termin yang mengacu kontrak, dengan validasi tidak melebihi sisa nilai kontrak
- [ ] Pembayaran & kartu piutang (AR)
- [ ] Cetak: penawaran, kontrak, invoice, kuitansi

### 7.4 Berikutnya — modul Accounting

- [ ] Jurnal umum + buku besar
- [ ] Posting otomatis dari invoice dan pembayaran lewat domain event
- [ ] Kas & bank + rekonsiliasi sederhana
- [ ] Neraca saldo, laba-rugi, neraca
- [ ] Penguncian periode (dokumen terkunci tidak bisa diubah)

---

## 8. Keputusan arsitektur (ADR)

### ADR-001 — Permission dari database, bukan library
**Status:** diterima · **Konteks:** butuh menu dan izin yang bisa diubah admin tanpa deploy.
**Keputusan:** tree `module_groups` → `modules` di DB; Role menyimpan `read/create/update/delete` sebagai jsonb array module ID; tanpa Spatie.
**Konsekuensi:** izin bisa diatur runtime; tapi snapshot izin dikunci sejak login sampai user logout.

### ADR-002 — Representasi uang
**Status:** ✅ diterima 2026-07-27
**Konteks:** kolom `decimal(18,2)` di PostgreSQL, tapi di-cast `float` di PHP dan `number` di JavaScript. Untuk nilai proyek miliaran dengan banyak baris, penjumlahan `float` bisa menyimpang beberapa rupiah, dan itu tidak bisa diterima di buku besar.

**Keputusan:** kolom tetap `decimal(18,2)`; perhitungan di server memakai **BCMath** lewat `app/Support/Money.php`; nilai dilewatkan ke frontend sebagai **string berskala tetap** (`"418985332.00"`), dan frontend hanya memformatnya untuk tampilan.

**Konsekuensi:**
- Skema tabel yang sudah ada tidak perlu diubah.
- Cast Eloquent memakai `decimal:2` (mengembalikan string), bukan `float`.
- Frontend dilarang mengubah string uang menjadi `number` lalu mengirimkannya kembali; pemisah ribuan dibersihkan sebelum submit.
- Modul **Invoice** dibangun sebelum keputusan ini dan masih memakai `float` — dicatat sebagai UT-1 dan harus dikonversi.

### ADR-003 — Struktur RAB sebagai pohon satu tabel
**Status:** diterima · **Konteks:** RAB butuh kedalaman bebas (kategori → sub-kelompok → item, kadang lebih).
**Keputusan:** satu tabel `invoice_items` dengan `parent_id` self-reference dan kolom `type`.
**Konsekuensi:** kedalaman bebas dan reorder mudah; tapi agregasi butuh rekursi, sehingga nilai tiap simpul disimpan (denormalisasi) dan dihitung ulang setiap simpan.

### ADR-004 — Simpan-ulang seluruh rincian saat update
**Status:** diterima · **Konteks:** menyamakan pohon lama dan baru (diffing) rawan salah.
**Keputusan:** saat update, seluruh baris rincian dihapus lalu disisipkan ulang dalam satu transaksi.
**Konsekuensi:** ID baris berubah tiap simpan. Aman selama tidak ada tabel lain yang mereferensikan baris rincian. **Harus ditinjau ulang** begitu ada opname/progress yang menunjuk baris pekerjaan tertentu.

---

## 9. Aturan pemeliharaan dokumen ini

`task.md` ikut berubah **pada perubahan yang mengubah bentuk atau kemampuan sistem** — bukan pada setiap penekanan tombol simpan.

**Wajib update kalau:**

| Perubahan | Bagian yang disentuh |
|---|---|
| Modul baru dibuat / status modul berubah | [§5](#5-peta-modul), [§6](#6-status-saat-ini) |
| Item backlog selesai | [§7](#7-backlog-kerja) — centang, jangan dihapus |
| Tabel/kolom database berubah | [§5](#5-peta-modul) dan ADR terkait bila menyangkut keputusan |
| Aturan atau larangan arsitektur berubah | [§4](#4-aturan-arsitektur) + `docs/ARCHITECTURE.md` |
| Ditemukan utang teknis baru | [§6](#6-status-saat-ini) tabel utang teknis |
| Keputusan arsitektur diambil/berubah | [§8](#8-keputusan-arsitektur-adr) — tambah ADR baru, jangan timpa yang lama |
| Istilah domain baru dipakai di kode | [§2](#2-glosarium-domain) |

**Tidak perlu update kalau:** perbaikan typo, penyesuaian gaya, penggantian nama variabel lokal, atau perubahan yang tidak mengubah perilaku.

**Tata cara:**
1. Perbarui bagian yang relevan **pada commit yang sama** dengan perubahan kodenya.
2. Perbarui tanggal *Terakhir diperbarui* di kepala dokumen.
3. Tambahkan baris ke [§10](#10-riwayat-perubahan).
4. Item backlog yang selesai **dicentang**, bukan dihapus — riwayat kerja ikut jadi dokumentasi.

---

## 10. Riwayat perubahan

| Tanggal | Perubahan |
|---|---|
| 2026-07-28 | Gabungkan branch `arkan` (grup sidebar terbuka otomatis di halaman aktif, tinggi label Switch sejajar Input) dan `iki` (kode otomatis untuk invoice/pelanggan/pemasok/item, dropdown aksi halaman di navbar) |
| 2026-07-28 | **Perbaikan penomoran kode**: urutan memakai perbandingan string, sehingga `CUST-999` dianggap lebih besar daripada `CUST-1000` dan penomoran macet setelah dokumen ke-999. Logika yang tersalin di 4 tempat disatukan jadi `App\Support\SequentialCode` (aturan) + trait `HasSequentialCode` (kueri), dengan 16 test termasuk batas 999 dan reset tahunan |
| 2026-07-28 | **Perbaikan seeding menu**: `migrate:fresh --seed` hanya menghasilkan 8 menu inti — Invoice dan kelima menu Master Data hilang karena didaftarkan lewat command `module:sync`, bukan lewat seeder. Ditambah `ModuleSyncSeeder` di `DatabaseSeeder` (setelah `CoreMenuSeeder`) plus 5 test yang menjaga keutuhan tree menu |
| 2026-07-27 | **Modul MasterData (inti)**: Customer, Supplier, Satuan, Kategori Item, dan Item dengan izin terpisah per entitas, filter jenis/kategori, proteksi hapus untuk data yang masih dipakai, dan seeder 21 satuan + 8 kategori pekerjaan. 18 test Pest |
| 2026-07-27 | **ADR-002 diputuskan** dan diterapkan: `app/Support/Money.php` (BCMath, string berskala tetap) + 9 test unit yang membuktikan penjumlahan tidak menyimpang |
| 2026-07-27 | **Perbaikan bug**: `ValidationException` pada request Inertia tertangkap handler umum dan berubah jadi halaman "Kesalahan Server" — form yang kolomnya belum lengkap tampak seperti error server, bukan pesan validasi. Test lama lolos karena tidak mengirim header `X-Inertia` |
| 2026-07-27 | Trait `Searchable`/`Sortable` dibereskan; Larastan turun dari 64 ke 49 error |
| 2026-07-27 | Identitas `LaraCorz` → `ERP` di seluruh kode, dokumen, i18n, kunci localStorage, stubs, dan CI |
| 2026-07-27 | `task.md` dibuat sebagai dokumen kendali proyek; arah proyek ditetapkan sebagai ERP kontraktor & interior |
| 2026-07-27 | Aturan arsitektur ERP ditulis di `docs/ARCHITECTURE.md`; skill `.claude/skills/` dibuat |
| 2026-07-27 | Perbaikan `SettingService::get()` — key ber-titik seperti `app.name` sebelumnya selalu mengembalikan nilai default |
| 2026-07-27 | Perbaikan `usePermission` — bentuk snapshot izin tidak dikenali frontend sehingga semua tombol aksi hilang setelah login, termasuk untuk super-admin |
| 2026-07-27 | Suite pengujian hijau seluruhnya (38 Pest, 23 Vitest). Sebelumnya 16 test gagal karena `Model::shouldBeStrict()` bertemu model factory yang setengah ter-hydrate, dan karena test bawaan Breeze tidak pernah disesuaikan dengan aturan aplikasi (field login `login` bukan `email`, kebijakan password, `username` wajib, User memakai soft delete) |
| 2026-07-27 | Modul Invoice/RAB: struktur berjenjang, diskon & PPN, halaman cetak A4, 13 test Pest + 14 test Vitest |
