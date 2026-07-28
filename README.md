# ERP — Kontraktor & Desain Interior

ERP modular berbasis **Laravel 13 + Vue 3 + Inertia 2** untuk kontraktor dan desain interior: penawaran/RAB berjenjang, kontrak & termin, penagihan, sampai pembukuan.

Permission 100% dari database (berbasis ID modul, tanpa Spatie) dan UI library buatan sendiri (ala shadcn, tanpa library UI pihak ketiga).

> **Arah proyek, peta modul, dan status pengerjaan ada di [`task.md`](task.md).** Baca itu dulu sebelum menulis kode.

## Stack

- Laravel 13 (PHP 8.3+)
- Vue 3 + Composition API + TypeScript
- Inertia.js 2
- Tailwind CSS 4 + Sass (sass-embedded)
- nwidart/laravel-modules
- tightenco/ziggy
- lucide-vue-next, CVA, clsx, tailwind-merge
- PostgreSQL (jsonb + GIN index)
- Pest, Vitest, Pint, Larastan, ESLint, Prettier
- Laravel Telescope (dev)

## Setup Cepat

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# atur DB_DATABASE / DB_USERNAME / DB_PASSWORD di .env sesuai PostgreSQL lokal
php artisan migrate --seed   # sudah termasuk module:sync (menu Invoice & Master Data)
php artisan storage:link
composer dev   # serve + queue + vite paralel
```

Login admin awal:
- Email: `admin@example.com` (atau username `admin`)
- Password: `password`

> Ganti password admin sebelum dipakai serius.

## Perintah Penting

| Perintah | Kegunaan |
|---|---|
| `php artisan module:sync` | Sinkronisasi modul ke tabel `module_groups` & `modules` (baca `Config/menu.php` tiap modul). Sudah dipanggil otomatis oleh `db:seed`; jalankan manual setelah menambah/mengubah `Config/menu.php`. |
| `php artisan module:make-crud {Module} {Model}` | Generate modul CRUD lengkap dari `stubs/erp/`. |
| `php artisan logs:prune` | Pangkas `admin_logs` & `system_logs` sesuai retensi. |
| `composer dev` | Server + queue + vite paralel. |
| `php artisan pail` | Tail log realtime. Dijalankan terpisah karena butuh `ext-pcntl` yang tidak tersedia di Windows. |
| `composer test` | Test Pest. |
| `npm run test` | Test Vitest. |
| `composer lint` | Pint + ESLint. |
| `composer analyse` | Larastan level 6. |
| `npm run type-check` | `vue-tsc --noEmit`. |

### Catatan menjalankan test

`phpunit.xml` menunjuk sqlite `:memory:`, tetapi produksi dan pengembangan memakai PostgreSQL dan driver sqlite belum tentu terpasang. Jalankan dengan override:

```bash
DB_CONNECTION=pgsql DB_HOST=127.0.0.1 DB_PORT=5432 \
DB_DATABASE=erp_test DB_USERNAME=postgres DB_PASSWORD=f1r3c0d3 \
php artisan test
```

## Konvensi

- Backend berlapis: **Controller tipis → Action/Service → Repository**. Query Eloquent hanya di Repository; operasi tulis hanya di Action.
- Halaman modul di `modules/{Module}/Resources/*.vue`, di-resolve lewat `modul::halaman`.
- Style modul di `modules/{Module}/assets/css/{slug}.css` (auto-load saat halaman modul dibuka).
- Permission: 100% dari DB (`module_groups` → `modules` tree + role `read/create/update/delete` jsonb array module ID).
- Tidak ada library UI pihak ketiga; semua komponen di `resources/js/components/ui/`.
- Uang selalu `decimal` di database dan dihitung di server. Frontend hanya menampilkan.
- Setiap perubahan yang mengubah bentuk atau kemampuan sistem ikut memperbarui `task.md`.

## Struktur Direktori (ringkas)

```
app/
├── Console/Commands/{ModuleSync,ModuleMakeCrud,LogsPrune}Command.php
├── Helpers/helpers.php
├── Http/Middleware/{EnsureModulePermission,HandleInertiaRequests,...}.php
├── Models/{User,Role,Module,ModuleGroup,AdminLog,Setting}.php
├── Observers/
├── Policies/ModulePolicy.php
├── Providers/
├── Services/{MenuService,ModuleRegistry,AdminLogService,SettingService,
│             FileService,LaravelLogReader,UserSessionService}.php
└── Support/{BaseRepository,SearchFilterDto,Traits/...}

modules/
├── AccessControl/   User, Role, Module
├── Activity/        AdminLog, SystemLog
├── Auth/            login, reset password, verifikasi email
├── General/         Dashboard, Notification, Profile, Setting
└── Invoice/         RAB / penawaran berjenjang  (akan dilebur ke modul Sales)

resources/
├── sass/{app.scss,_tokens.scss,_base.scss,_utilities.scss}
└── js/
    ├── app.ts             resolver modular
    ├── layouts/{AppLayout,AuthLayout,partials}
    ├── components/{ui,shared}
    ├── composables/
    ├── i18n/{id,en}.ts
    └── pages/{dashboard,auth,profile,errors}

database/migrations/   semua migrasi, termasuk milik modul
stubs/erp/             stubs untuk module:make-crud
.claude/skills/        panduan kerja: erp-module, erp-task, erp-review
```

## Dokumentasi

| Berkas | Isi |
|---|---|
| [`task.md`](task.md) | **Mulai dari sini.** Scope ERP, glosarium domain, alur dokumen, peta modul, status, backlog, ADR. |
| [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) | Lapisan backend, alasan Action/DTO/event, larangan, aturan domain keuangan. |
| [`docs/MODULES.md`](docs/MODULES.md) | Cara membuat modul baru. |
| [`docs/COMPONENTS.md`](docs/COMPONENTS.md) | Referensi UI library + composable (props/emits/slot, contoh kode). |
| [`docs/CUSTOM_COMPONENT.md`](docs/CUSTOM_COMPONENT.md) | Panduan membuat komponen baru (CVA, tokens, a11y, checklist). |
| [`docs/STATIC_ANALYSIS.md`](docs/STATIC_ANALYSIS.md) | Setup Larastan/PHPStan. |
