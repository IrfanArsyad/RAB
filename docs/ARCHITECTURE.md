# Arsitektur ERP

Dokumen ini menjelaskan **bagaimana** sistem disusun dan **kenapa**. Untuk *apa yang dibangun* dan *sudah sampai mana*, lihat [`task.md`](../task.md).

## Prinsip Inti

1. **Modular monolith** — setiap fitur bisnis berdiri sendiri di `modules/{Nama}/`. Satu deployment, tapi batas antar modul dijaga seperti batas layanan.
2. **Permission by Module ID (jsonb)** — `roles` punya 4 kolom jsonb (`read`, `create`, `update`, `delete`) berisi array ID modul, plus `extra` jsonb keyed per module name. `["*"]` = super-admin.
3. **Tree modul = menu + permission** — `module_groups → modules` (parent/child, leaf vs container) adalah satu-satunya sumber. Container otomatis muncul jika ≥1 leaf descendant lolos `read`.
4. **UI library sendiri** — tidak ada library UI pihak ketiga. Semua komponen di `resources/js/components/ui/`, ala shadcn dengan CVA.
5. **Server yang berwenang atas angka** — frontend boleh menghitung untuk tampilan, tapi nilai yang disimpan selalu hasil hitung server.

## Keputusan Terkunci

- **Satu user satu role** (`users.role_id` FK restrictOnDelete). Tidak ada pivot multi-role.
- **jsonb bukan pivot** — performa baca cepat, mutasi atomik (`whereJsonContains`), GIN index di Postgres.
- **Spatie ditolak** — sistem permission sengaja custom karena unit-nya adalah Module ID (bukan permission name) dan dinamis (modul baru = self-register lewat `module:sync`).
- **Tanpa agency / multi-tenant** — disimpan sebagai lapisan masa depan: bila perlu, tambahkan `agency_id` di `users` + global scope, tanpa mengubah permission.
- **Container vs Leaf** — permission hanya berlaku pada leaf; container hanya wadah menu. Validasi tree di Form Request.
- **Observer Module** — saat module dihapus, ID-nya dibersihkan dari semua jsonb role (jsonb tidak punya FK). Cache menu/permission di-flush via Observer Module/ModuleGroup/Role.

---

## Lapisan Backend

```
HTTP Request
   │
   ├─ FormRequest ....... validasi bentuk + authorize()
   ├─ DTO ............... objek readonly, dibuat dari FormRequest
   ├─ Controller ........ tipis: terima → panggil → kembalikan Response
   ├─ Action ............ SATU operasi tulis, transaksional
   ├─ Service ........... orkestrasi & query kompleks lintas entity
   ├─ Repository ........ satu-satunya tempat query Eloquent
   ├─ Model ............. data + relasi + cast
   └─ Event ............. efek samping: jurnal, notifikasi, audit
```

### Kenapa Action dipisah dari Service

Service cenderung tumbuh jadi tempat sampah: satu class berisi create, update, hitung, ekspor, dan kirim email. Begitu satu operasi berubah, seluruh class harus dibaca ulang.

**Action = satu operasi tulis.** `CreateQuotation`, `ApproveContract`, `PostJournalEntry`. Ukurannya kecil, batas transaksinya jelas, dan bisa dipanggil dari controller, command, job, atau test tanpa membawa dependensi yang tidak dipakai.

**Service tetap ada** untuk yang bukan satu operasi tulis: orkestrasi baca, query kompleks lintas entity, dan kalkulasi yang dipakai beberapa Action.

**Master data dikecualikan.** Entitas master (Customer, Supplier, Item, Satuan, Kategori) tidak punya aturan bisnis pada operasi tulisnya — create/update/delete hanya menyimpan apa yang divalidasi. Membungkusnya dengan Action hanya menambah berkas tanpa menambah kejelasan, jadi Controller boleh langsung memakai Repository. Begitu sebuah entitas mulai punya status, alur persetujuan, perhitungan, atau efek samping, ia bukan master data lagi dan Action menjadi wajib.

### Kenapa DTO

FormRequest adalah objek HTTP. Kalau ia diteruskan sampai ke lapisan bisnis, lapisan bisnis jadi tidak bisa dipanggil dari command atau job tanpa memalsukan request. DTO memutus ketergantungan itu: `final readonly class` dengan `::fromRequest()`, dan lapisan bisnis hanya kenal DTO.

### Kenapa domain event

Menyimpan invoice memicu posting jurnal. Kalau kode posting jurnal ditulis di dalam `CreateInvoice`, modul Sales jadi tahu isi dalam modul Accounting — dan setiap penambahan efek samping menambah baris di Action yang sama.

Dengan event, `CreateInvoice` hanya menyiarkan `InvoiceCreated`. Modul Accounting mendengarkannya. Menambah efek samping berarti menambah listener, bukan menyunting Action.

### Larangan

| Larangan | Alasan |
|---|---|
| Query Eloquent di Controller atau komponen Vue | Menyulitkan pengujian dan menyebarkan aturan data |
| Aturan bisnis di Model atau template | Aturan harus satu tempat, bisa diuji tanpa HTTP |
| Modul A meng-query Model milik modul B | Pakai Service/contract publik modul B atau event |
| `float` untuk uang di perhitungan final | Pembulatan menyimpang — lihat ADR-002 di `task.md` |
| Menghitung total di frontend lalu menyimpannya | Server yang berwenang |
| Operasi multi-tabel tanpa `DB::transaction()` | Data setengah jadi saat gagal di tengah |
| Mengubah dokumen yang sudah diposting ke jurnal | Buku besar harus bisa ditelusuri; batalkan lewat jurnal balik |

---

## Struktur Modul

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
├── Config/menu.php         dibaca `php artisan module:sync`
├── Resources/              halaman & komponen Vue
├── Routes/{web,api}.php
└── assets/css/{slug}.css   auto-load saat halaman modul dibuka
```

**Migrasi ada di `database/migrations/`, bukan di dalam modul.** Repo ini tidak memuat ServiceProvider per modul, jadi migrasi di dalam folder modul tidak akan terbaca.

**Route modul dimuat otomatis** oleh `routes/web.php` yang melakukan glob ke `modules/*/Routes/web.php`.

---

## Aturan Domain Keuangan

Berlaku untuk semua modul yang menyentuh angka rupiah.

- Kolom uang `decimal(18,2)`, volume `decimal(15,2)`. Tidak pernah `float` di skema.
- Pembulatan dilakukan **satu kali di akhir** rantai hitung, bukan di tiap langkah.
- Diskon tidak boleh membuat dasar pengenaan pajak negatif; batasi ke nilai subtotal.
- Nilai turunan (subtotal, pajak, total) disimpan hasil hitung server dan dihitung ulang setiap simpan — jangan percaya nilai kiriman klien.
- Rumus yang dicerminkan di frontend wajib diberi komentar yang menyebut method server-nya, dan diuji dengan angka yang sama di kedua sisi.
- Dokumen keuangan yang sudah diposting bersifat *append-only*: koreksi lewat dokumen pembalik, bukan `UPDATE`.

---

## Cache Strategy

| Key | Isi | Flush |
|---|---|---|
| `modules.map` | name → ID | Observer Module |
| `modules.summary` | id+name array ringan untuk shared props | Observer Module |
| `menu.role.{id}` | tree menu terfilter per role | Observer Module/ModuleGroup/Role |
| `settings.all` | semua setting | `SettingService::set()` |

**Snapshot izin** disimpan di session saat login (`UserSessionService`). Selama session hidup, cek izin dan menu dibaca dari snapshot tanpa query DB. Konsekuensi yang disengaja: mengubah permission role tidak berlaku untuk user yang sedang login sampai ia logout.

---

## Logging

- **admin_logs** — jejak aksi manusia (immutable, queued via trait `LogsAdminActivity`).
- **system_logs** — kejadian teknis (job_failed, exception handler, scheduler).
- Retensi: command `logs:prune` (default admin 180 hari, system 90 hari) dijadwalkan harian.

---

## Frontend Architecture

- **Resolver** di `app.ts` map `module::path` → `modules/{Studly}/Resources/{path}.vue`; tanpa `::` → core `resources/js/pages/`.
- **Shared props** via `HandleInertiaRequests`: `auth.user`, `auth.permissions`, `auth.snapshot`, `menu`, `modules`, `flash`, `app`, `ziggy`.
- **Composables**: `usePermission`, `useToast`, `useConfirm`, `useTheme`, `useDataTable`, `useAppForm`, `useShortcut`.

### Bentuk `auth.permissions`

Backend mengirim **dua bentuk berbeda** dan frontend wajib mengenali keduanya:

| Kondisi | Bentuk |
|---|---|
| Snapshot session ada (normal setelah login) | `{ "1": { name, read, create, update, delete, extra } }` — module ID → izin per aksi |
| Snapshot belum ada (fallback) | `{ read: [1,2], create: ["*"] }` — aksi → daftar module ID |

`usePermission` menangani keduanya. Perbedaan ini pernah membuat seluruh tombol aksi hilang setelah login karena frontend hanya mengenali bentuk kedua.

---

## Lapisan Masa Depan

- **Multi-tenant**: tambah `agency_id` + global scope di model bisnis.
- **API**: `routes/api.php` sudah ada placeholder; Sanctum sudah terinstal.
- **SSR**: `ssr.ts` disiapkan namun belum diaktifkan.
