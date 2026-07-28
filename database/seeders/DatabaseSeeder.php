<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            // Menu inti + grup modul. Harus paling awal: ModuleSyncSeeder
            // mencari grup berdasarkan nama, dan SampleRolesSeeder memetakan
            // izin berdasarkan ID modul.
            CoreMenuSeeder::class,
            ModuleSyncSeeder::class,

            RoleSeeder::class,
            AdminUserSeeder::class,
            SettingsSeeder::class,
            MasterDataSeeder::class,

            // Sample data — comment kalau gak mau di-seed di production
            SampleRolesSeeder::class,
            SampleUsersSeeder::class,
        ]);
    }
}
