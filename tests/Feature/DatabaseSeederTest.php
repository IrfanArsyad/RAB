<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Module;
use App\Models\ModuleGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Menu terbentuk dari dua sumber: CoreMenuSeeder dan command `module:sync`.
 * Selama sync belum masuk ke dalam DatabaseSeeder, `migrate:fresh --seed`
 * menghasilkan aplikasi tanpa menu Invoice maupun Master Data — dan itu baru
 * ketahuan saat dibuka di browser. Test ini menjaga keduanya tetap utuh.
 */
class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_registers_core_and_module_menus(): void
    {
        $this->seed();

        $names = Module::query()->pluck('name')->all();

        // Dari CoreMenuSeeder
        foreach (['dashboard', 'user-management', 'role-management', 'module-management', 'settings'] as $core) {
            $this->assertContains($core, $names, "Menu inti '{$core}' hilang setelah seeding.");
        }

        // Dari module:sync — inilah yang sebelumnya tidak ikut ter-seed
        foreach ([
            'invoice',
            'master-data',
            'master-customer',
            'master-supplier',
            'master-item-category',
            'master-item',
            'master-unit',
        ] as $module) {
            $this->assertContains($module, $names, "Menu modul '{$module}' hilang setelah seeding.");
        }
    }

    public function test_every_module_is_either_a_valid_leaf_or_a_container(): void
    {
        $this->seed();

        foreach (Module::query()->get() as $module) {
            $isContainer = $module->url === null && $module->route_name === null;

            if ($isContainer) {
                $this->assertTrue(
                    Module::query()->where('parent_id', $module->id)->exists(),
                    "Container '{$module->name}' tidak punya anak, jadi tidak akan pernah muncul di menu.",
                );

                continue;
            }

            $this->assertNotNull($module->url, "Daun '{$module->name}' wajib punya url.");
            $this->assertNotNull($module->route_name, "Daun '{$module->name}' wajib punya route_name.");
        }
    }

    public function test_root_modules_belong_to_a_group_and_children_do_not(): void
    {
        $this->seed();

        foreach (Module::query()->get() as $module) {
            if ($module->parent_id === null) {
                $this->assertNotNull(
                    $module->module_group_id,
                    "Modul root '{$module->name}' wajib punya grup, kalau tidak ia tidak tampil di sidebar.",
                );

                continue;
            }

            $this->assertNull(
                $module->module_group_id,
                "Modul anak '{$module->name}' tidak boleh punya grup; grup hanya di root.",
            );
        }
    }

    public function test_seeding_is_idempotent(): void
    {
        $this->seed();
        $firstCount = Module::query()->count();
        $groupCount = ModuleGroup::query()->count();
        $userCount = User::query()->count();

        $this->seed();

        $this->assertSame($firstCount, Module::query()->count());
        $this->assertSame($groupCount, ModuleGroup::query()->count());
        $this->assertSame($userCount, User::query()->count());
    }

    public function test_super_admin_account_is_created(): void
    {
        $this->seed();

        $admin = User::query()->where('email', 'admin@example.com')->first();

        $this->assertNotNull($admin);
        $this->assertTrue($admin->hasPermission('read', 'master-customer'));
        $this->assertTrue($admin->hasPermission('create', 'invoice'));
    }
}
