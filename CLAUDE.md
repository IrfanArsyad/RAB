# CLAUDE.md — ERP Kontraktor & Interior

ERP modular **Laravel 13 + Vue 3 + Inertia 2** untuk kontraktor & desain interior. Permission 100% dari DB (module tree), UI library sendiri (ala shadcn), tanpa library UI pihak ketiga.

> **Baca [`task.md`](task.md) lebih dulu** — di situ scope, glosarium domain, peta modul, status, backlog, dan ADR. Jangan mulai menulis kode sebelum tahu modul yang disentuh ada di mana pada peta itu.
>
> Untuk detail lain, buka `docs/` (jangan grep buta) — pointer di bawah.

## Skill yang tersedia
| Skill | Dipakai kapan |
|---|---|
| `erp-module` | Membuat/mengubah modul: entitas, endpoint, halaman, tabel |
| `erp-task` | Menyinkronkan `task.md` setelah perubahan |
| `erp-review` | Review sendiri sebelum melapor/commit |

## Stack
PHP 8.3+ · Laravel 13 · Inertia 2 · Vue 3 (Composition API + TS) · Tailwind 4 + Sass · nwidart/laravel-modules · Ziggy · PostgreSQL (jsonb + GIN) · Pest · Vitest · Pint · Larastan (lvl 6) · ESLint · Prettier · Telescope (dev).

## Perintah
| Aksi | Perintah |
|---|---|
| Dev (serve+queue+vite) | `composer dev` |
| Tail log realtime | `php artisan pail` (terpisah; butuh ext-pcntl, tidak jalan di Windows) |
| Test PHP | `composer test` (Pest) |
| Test JS | `npm run test` (Vitest) |
| Lint | `composer lint` (Pint + ESLint) · `./vendor/bin/pint` saja untuk PHP |
| Static analysis | `composer analyse` (Larastan lvl 6) |
| Type-check TS | `npm run type-check` |
| Sync modul → DB | `php artisan module:sync` |
| Generate CRUD modul | `php artisan module:make-crud {Module} {Model}` |
| Prune log | `php artisan logs:prune` |

**Menjalankan test:** `phpunit.xml` menunjuk sqlite `:memory:` tapi driver sqlite tidak terpasang. Pakai override PostgreSQL:
```bash
DB_CONNECTION=pgsql DB_HOST=127.0.0.1 DB_PORT=5432 \
DB_DATABASE=erp_test DB_USERNAME=postgres DB_PASSWORD=f1r3c0d3 \
php artisan test
```

## Arsitektur

**Lapisan backend** — detail & alasan di `docs/ARCHITECTURE.md`:
```
FormRequest → DTO → Controller (tipis) → Action (1 operasi tulis, transaksional)
                                       → Service (orkestrasi & query kompleks)
                                       → Repository (satu-satunya query Eloquent)
                                       → Model (data + relasi + cast)
                                       → Event (efek samping: jurnal, notifikasi, audit)
```
Response API `{ success, data, message }`.

**Larangan keras:**
- Query Eloquent di Controller atau komponen Vue
- Aturan bisnis di Model atau template
- Modul A meng-query Model milik modul B — pakai Service/contract publik atau event
- `float` untuk uang di perhitungan final (kolom `decimal`, hitung di server)
- Menghitung total di frontend lalu menyimpannya — server yang berwenang
- Operasi multi-tabel tanpa `DB::transaction()`
- Mengubah dokumen yang sudah diposting ke jurnal — batalkan lewat jurnal balik
- Menambah library UI pihak ketiga — extend `resources/js/components/ui/`
- Mengubah DB/migrasi/seeder tanpa konfirmasi

**Modul** (`modules/`, nwidart):
- `AccessControl` — User, Role, Module management.
- `Activity` — AdminLog, SystemLog (SystemLog dibaca dari file log via `LaravelLogReader`).
- `Auth` — login, register-less, password reset, verify email.
- `General` — Dashboard, Notification, Profile, Setting.
- `MasterData` — Customer, Supplier, Satuan, Kategori Item, Item. Izin terpisah per entitas (`master-customer`, `master-supplier`, …).
- `Invoice` — RAB/penawaran berjenjang (akan dilebur ke modul `Sales`, lihat `task.md` §5).

**Uang:** kolom `decimal`, hitung dengan `App\Support\Money` (BCMath), lewatkan ke frontend sebagai string. Jangan `float`. Modul Invoice masih memakai `float` — utang teknis UT-1.

Struktur tiap modul: `App/{Actions,DTO,Enums,Events,Http/{Controllers,Requests,Resources},Listeners,Models,Policies,Repositories,Services}`, `Resources/{Page}/*.vue`, `Routes/{web,api}.php`, `Config/menu.php`, `assets/css/{slug}.css` (auto-load saat halaman modul dibuka).

**Migrasi ada di `database/migrations/`**, bukan di dalam modul — tidak ada ServiceProvider per modul yang meregistrasinya.

**Inti `app/`:**
- Models: `User, Role, Module, ModuleGroup, AdminLog, Setting` (+ `Concerns/`).
- Services: `MenuService, ModuleRegistry, AdminLogService, SettingService, FileService, LaravelLogReader, UserSessionService`.
- Support: `BaseRepository, SearchFilterDto, Traits/{Searchable,Sortable,HasActiveScope,SerializesDates,LogsAdminActivity}`.
- Middleware: `EnsureModulePermission, HandleInertiaRequests, SecurityHeaders, SetLocale, TrackLastActivity`.
- Policy: `ModulePolicy`. Command: `ModuleSync, ModuleMakeCrud, LogsPrune`.

**Permission:** `module_groups` → `modules` (tree). Role menyimpan `read/create/update/delete` sebagai jsonb array of module ID. Enforce via `EnsureModulePermission` + `ModulePolicy`. Tidak ada Spatie.

Snapshot izin dibuat saat login dan disimpan di session. `auth.permissions` dikirim dalam **dua bentuk** (snapshot map vs jsonb Role) — `usePermission` menangani keduanya; jangan asumsikan satu bentuk saja.

**Frontend:** resolver modular di `resources/js/app.ts` (`module::path`). Komponen UI hanya di `resources/js/components/ui/` (CVA + clsx + tailwind-merge, lucide-vue-next). Tokens style di `resources/sass/_tokens.scss`.

## Konvensi
- `declare(strict_types=1);` + PSR-12. Prefer Eloquent, Form Request, Action/Service, Resource.
- Vue: `<script setup>` + TS, hindari `any`, named exports, jangan mutasi prop langsung.
- Semua teks UI lewat `t()`; tambahkan key ke `resources/js/i18n/id.ts` **dan** `en.ts`.
- Warna dari CSS variable, jangan hardcode — dark mode harus ikut benar.
- Test wajib: Pest untuk aturan bisnis & izin, Vitest untuk logika murni frontend.
- Commit: imperatif, atomik, TANPA co-author/embel Claude. Branch: `feature/`, `fix/`, `hotfix/`.
- **Setiap perubahan yang mengubah bentuk atau kemampuan sistem wajib memperbarui `task.md`** pada commit yang sama (lihat skill `erp-task`).

## Docs (baca sesuai kebutuhan, jangan semua)
- `task.md` — scope, glosarium domain, peta modul, status, backlog, ADR.
- `docs/ARCHITECTURE.md` — lapisan, alasan Action/DTO/event, larangan, aturan domain keuangan.
- `docs/COMPONENTS.md` — referensi UI library + composable (props/emits/slot).
- `docs/CUSTOM_COMPONENT.md` — panduan bikin komponen (CVA, tokens, a11y, checklist).
- `docs/MODULES.md` — cara bikin modul baru.
- `docs/STATIC_ANALYSIS.md` — setup Larastan/PHPStan.
