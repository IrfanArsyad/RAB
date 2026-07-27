<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Modules\MasterData\App\Models\ItemCategory;
use Modules\MasterData\App\Models\Unit;

/**
 * Data acuan awal yang praktis selalu dipakai proyek konstruksi/interior.
 * Aman dijalankan berulang: kunci pencocokannya `code`.
 */
class MasterDataSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->seedUnits();
        $this->seedItemCategories();
    }

    private function seedUnits(): void
    {
        $units = [
            ['code' => 'm2', 'name' => 'Meter persegi', 'description' => 'Luasan: dinding, lantai, plafon'],
            ['code' => 'm3', 'name' => 'Meter kubik', 'description' => 'Volume: beton, galian, urugan'],
            ['code' => "m'", 'name' => 'Meter lari', 'description' => 'Panjang: plint, list, bouwplank'],
            ['code' => 'm', 'name' => 'Meter'],
            ['code' => 'kg', 'name' => 'Kilogram', 'description' => 'Pembesian'],
            ['code' => 'ton', 'name' => 'Ton'],
            ['code' => 'bh', 'name' => 'Buah'],
            ['code' => 'unit', 'name' => 'Unit'],
            ['code' => 'set', 'name' => 'Set'],
            ['code' => 'ls', 'name' => 'Lump sum', 'description' => 'Pekerjaan borongan tanpa rincian volume'],
            ['code' => 'titik', 'name' => 'Titik', 'description' => 'Instalasi listrik & plumbing'],
            ['code' => 'rit', 'name' => 'Rit', 'description' => 'Angkutan material per rit'],
            ['code' => 'zak', 'name' => 'Zak', 'description' => 'Semen'],
            ['code' => 'lbr', 'name' => 'Lembar', 'description' => 'Multipleks, gypsum, GRC'],
            ['code' => 'btg', 'name' => 'Batang', 'description' => 'Besi, hollow, kayu'],
            ['code' => 'dus', 'name' => 'Dus'],
            ['code' => 'kaleng', 'name' => 'Kaleng', 'description' => 'Cat'],
            ['code' => 'hari', 'name' => 'Hari', 'description' => 'Sewa alat / upah harian'],
            ['code' => 'bln', 'name' => 'Bulan'],
            ['code' => 'org', 'name' => 'Orang'],
            ['code' => 'oh', 'name' => 'Orang-hari', 'description' => 'Satuan upah pada AHSP'],
        ];

        foreach ($units as $index => $unit) {
            Unit::query()->updateOrCreate(
                ['code' => $unit['code']],
                [
                    'name' => $unit['name'],
                    'description' => $unit['description'] ?? null,
                    'order' => $index + 1,
                    'is_active' => true,
                ],
            );
        }
    }

    private function seedItemCategories(): void
    {
        // Mengikuti pengelompokan yang lazim pada RAB bangunan.
        $categories = [
            ['code' => 'PERSIAPAN', 'name' => 'Pekerjaan Persiapan'],
            ['code' => 'TANAH', 'name' => 'Pekerjaan Tanah & Pondasi'],
            ['code' => 'STRUKTUR', 'name' => 'Pekerjaan Struktur'],
            ['code' => 'ARSITEKTUR', 'name' => 'Pekerjaan Arsitektur'],
            ['code' => 'ME', 'name' => 'Pekerjaan Mekanikal & Elektrikal'],
            ['code' => 'SANITASI', 'name' => 'Pekerjaan Sanitasi'],
            ['code' => 'INTERIOR', 'name' => 'Pekerjaan Interior & Furnitur'],
            ['code' => 'LAIN', 'name' => 'Lain-lain'],
        ];

        foreach ($categories as $index => $category) {
            ItemCategory::query()->updateOrCreate(
                ['code' => $category['code']],
                [
                    'name' => $category['name'],
                    'order' => $index + 1,
                    'is_active' => true,
                ],
            );
        }
    }
}
