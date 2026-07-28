<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Mendaftarkan modul bisnis ke tabel `modules` dengan menjalankan `module:sync`,
 * yang membaca `Config/menu.php` tiap modul.
 *
 * Tanpa ini, `migrate:fresh --seed` hanya menghasilkan menu inti dari
 * CoreMenuSeeder — Invoice dan Master Data ikut hilang karena keduanya
 * didaftarkan lewat command, bukan lewat seeder. Wajib berjalan setelah
 * CoreMenuSeeder karena sync mencari `module_groups` berdasarkan nama.
 */
class ModuleSyncSeeder extends Seeder
{
    public function run(): void
    {
        Artisan::call('module:sync');

        $this->command?->getOutput()->writeln(
            '  <fg=gray>'.trim(Artisan::output()).'</>',
        );
    }
}
