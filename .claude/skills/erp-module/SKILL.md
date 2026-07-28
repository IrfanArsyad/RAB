---
name: erp-module
description: Bikin atau ubah modul ERP di repo ini (modules/{Modul}) sesuai lapisan Controller → Action/Service → Repository, permission dari DB, i18n, dan pengujian. Pakai setiap kali menambah entitas bisnis, endpoint, halaman Inertia, atau tabel baru — termasuk saat memodifikasi modul yang sudah ada seperti Invoice, MasterData, Sales, Accounting.
---

# Membangun modul ERP

Ikuti urutan ini. Melompati langkah menghasilkan modul yang tidak konsisten dengan sisa sistem.

## 0. Baca dulu

- `task.md` — cek modul ini ada di peta modul (§5) dan backlog (§7), dan pastikan prasyaratnya sudah siap menurut urutan ketergantungan (§7.0). Kalau modulnya belum ada di peta, tambahkan dulu sebelum menulis kode.
- `docs/ARCHITECTURE.md` — lapisan dan larangan.
- Satu modul yang sudah jadi sebagai contoh hidup: `modules/Invoice/`.

## 1. Rancang dulu, ketik belakangan

Jawab tiga hal ini sebelum membuat file:

1. **Entitas apa dan dokumen apa.** Dokumen bisnis (punya status & alur persetujuan) diperlakukan berbeda dari master data (CRUD biasa).
2. **Siapa yang mereferensikan siapa.** Master data tidak boleh menunjuk dokumen. Dokumen menunjuk master data.
3. **Efek samping apa yang muncul.** Kalau menyimpan dokumen memicu jurnal / notifikasi / perubahan stok — itu **domain event**, bukan kode tambahan di dalam Action.

## 2. Struktur direktori

```
modules/{Modul}/
├── App/
│   ├── Actions/            satu file = satu operasi tulis
│   ├── DTO/                readonly, ::fromRequest()
│   ├── Enums/              status dokumen, tipe
│   ├── Events/             domain event
│   ├── Http/{Controllers,Requests,Resources}/
│   ├── Listeners/
│   ├── Models/
│   ├── Policies/
│   ├── Repositories/
│   └── Services/
├── Config/menu.php
├── Resources/              halaman & komponen Vue
├── Routes/{web,api}.php
└── assets/css/{slug}.css
```

Migrasi tetap di `database/migrations/` (repo ini tidak memuat migrasi per modul — tidak ada ServiceProvider modul yang meregistrasinya).

## 3. Backend, berurutan

**Migrasi** — `declare(strict_types=1);`, nama tabel jamak snake_case, uang `decimal(18,2)`, volume `decimal(15,2)`, FK eksplisit dengan `cascadeOnDelete`/`nullOnDelete`, index untuk kolom yang sering difilter, `softDeletes()` untuk entitas yang bisa dihapus user.

**Model** — hanya data, relasi, cast, scope. Tambahkan blok `@property` supaya Larastan tahu tipe kolom. Pakai trait yang sudah ada: `Searchable`, `Sortable`, `SerializesDates`, `HasActiveScope`, `LogsAdminActivity`.

**Enum** — status dokumen dan tipe selalu PHP enum berbacking string, jangan string lepas.

**DTO** — `final readonly class`, punya `::fromRequest(FormRequest $r): self`. Ini yang menyeberang dari HTTP ke Action.

**Repository** — `extends BaseRepository`, `model()` mengembalikan FQCN. Satu-satunya tempat query Eloquent.

**Action** — satu operasi tulis per class, method `handle()` atau `__invoke()`, dibungkus `DB::transaction()`, menerima DTO dan mengembalikan model/DTO. Contoh: `CreateQuotation`, `ApproveContract`, `PostJournalEntry`.

**Service** — orkestrasi baca, query kompleks lintas entity, kalkulasi. Tanpa state.

**FormRequest** — `authorize()` mengecek `hasPermission()`, `rules()`, plus `attributes()` dan `messages()` berbahasa Indonesia. Validasi struktural yang tidak bisa diungkapkan wildcard ditaruh di `after()`.

**Resource** — bentuk output untuk props Inertia dan API. Jangan kirim model mentah.

**Controller** — tipis. Terima request → panggil Action/Service → kembalikan `Inertia::render` atau `redirect()`. Dilarang berisi query atau aturan bisnis.

**Routes** — `Route::middleware(['auth'])->prefix(...)->name(...)->middleware('module.permission:{modul},read')`, lalu per-route tambahkan `create`/`update`/`delete`. Route statis (`/create`) **harus** dideklarasikan sebelum route parameter (`/{id}`).

**Config/menu.php** — daftarkan modul, lalu jalankan `php artisan module:sync`.

## 4. Frontend

- Halaman Inertia di `modules/{Modul}/Resources/*.vue`, dirender dengan nama `{slug}::{halaman}`.
- `<script setup lang="ts">`, hindari `any`, named export.
- Komponen UI **hanya** dari `resources/js/components/ui/`. Dilarang menambah library UI pihak ketiga; kalau kurang, tambahkan komponen baru di sana mengikuti `docs/CUSTOM_COMPONENT.md`.
- Semua teks lewat `t('namespace.key')`; tambahkan key ke `resources/js/i18n/id.ts` **dan** `en.ts`.
- Warna wajib dari CSS variable (`var(--text-strong)`, `var(--surface-raised)`); dilarang hardcode agar dark mode konsisten.
- Tombol aksi dibungkus `usePermission().can('create', '{modul}')`.
- Jangan mengubah properti objek prop langsung (`vue/no-mutating-props`); sediakan fungsi setter atau emit.
- Angka: hitung ulang di frontend hanya untuk tampilan langsung. **Nilai yang disimpan tetap hasil hitung server.** Kalau frontend punya cermin rumus server, tulis komentar yang menyebut nama method server-nya.

## 5. Pengujian — wajib, bukan opsional

**Pest** (`tests/Feature/{Modul}Test.php`) minimal menutup:
- akses ditolak tanpa izin (403) dan diizinkan dengan izin
- happy path create dan update
- setiap aturan bisnis yang ditulis di Action/Service — satu test per aturan
- validasi yang gagal
- kalkulasi angka dengan nilai konkret, bukan sekadar "tidak null"

Model factory dipakai dengan `->refresh()` sebelum `actingAs()`, karena `Model::shouldBeStrict()` melempar `MissingAttributeException` untuk atribut yang belum ter-hydrate.

**Vitest** untuk logika murni di frontend (kalkulasi, transformasi pohon, permission).

## 6. Verifikasi sebelum menyatakan selesai

Jalankan semuanya, laporkan hasil apa adanya:

```bash
./vendor/bin/pint modules/{Modul}
./vendor/bin/phpstan analyse modules/{Modul} --memory-limit=1G
npm run type-check
npx eslint modules/{Modul}
npx vitest run
DB_CONNECTION=pgsql DB_DATABASE=erp_test DB_USERNAME=postgres DB_PASSWORD=f1r3c0d3 \
  php artisan test --filter={Modul}
```

Catatan lingkungan: `phpunit.xml` menunjuk sqlite `:memory:` tapi driver sqlite tidak terpasang, jadi test dijalankan dengan env override PostgreSQL di atas.

ESLint di repo ini memang menyisakan ratusan *warning* gaya indentasi di semua modul — itu kondisi eksisting. Yang tidak boleh bertambah adalah **error**.

## 7. Tutup pekerjaan

Pastikan seluruh **Definition of Done (§8)** terpenuhi, lalu perbarui `task.md`: status modul di §5, centang item backlog di §7, catat utang teknis baru di §6, tambah ADR di §9 kalau ada keputusan arsitektur, dan tambahkan baris ke §11. Aturan lengkapnya ada di skill `erp-task`.
