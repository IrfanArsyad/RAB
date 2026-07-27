<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\MasterData\App\Models\Customer;
use Modules\MasterData\App\Models\Item;
use Modules\MasterData\App\Models\ItemCategory;
use Modules\MasterData\App\Models\Supplier;
use Modules\MasterData\App\Models\Unit;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->superAdmin()->create();
    }

    private function guest(): User
    {
        return User::factory()->create();
    }

    // ── Izin ────────────────────────────────────────────────────────────

    public function test_every_master_page_requires_permission(): void
    {
        $user = $this->guest();

        foreach (['customers', 'suppliers', 'units', 'item-categories', 'items'] as $path) {
            $this->actingAs($user)->get("/master/{$path}")->assertForbidden();
        }
    }

    public function test_every_master_page_is_displayed_for_permitted_user(): void
    {
        $admin = $this->admin();

        foreach (['customers', 'suppliers', 'units', 'item-categories', 'items'] as $path) {
            $this->actingAs($admin)->get("/master/{$path}")->assertOk();
        }
    }

    // ── Customer ────────────────────────────────────────────────────────

    public function test_customer_can_be_created(): void
    {
        $this->actingAs($this->admin())
            ->post('/master/customers', [
                'code' => 'CUST-001',
                'name' => 'PT. Contoh Properti',
                'type' => 'company',
                'city' => 'Jakarta Selatan',
                'payment_term_days' => 30,
                'is_active' => true,
            ])
            ->assertSessionHasNoErrors();

        $customer = Customer::query()->where('code', 'CUST-001')->firstOrFail();

        $this->assertSame('PT. Contoh Properti', $customer->name);
        $this->assertSame(30, $customer->payment_term_days);
    }

    public function test_customer_code_must_be_unique(): void
    {
        $admin = $this->admin();
        $payload = ['code' => 'CUST-001', 'name' => 'Klien A', 'type' => 'company'];

        $this->actingAs($admin)->post('/master/customers', $payload)->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/master/customers', $payload)->assertSessionHasErrors('code');
    }

    public function test_customer_code_rejects_spaces(): void
    {
        $this->actingAs($this->admin())
            ->post('/master/customers', ['code' => 'CUST 001', 'name' => 'Klien A', 'type' => 'company'])
            ->assertSessionHasErrors('code');
    }

    public function test_customer_can_keep_its_own_code_when_updated(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/master/customers', ['code' => 'CUST-001', 'name' => 'Klien A', 'type' => 'company']);
        $customer = Customer::query()->where('code', 'CUST-001')->firstOrFail();

        $this->actingAs($admin)
            ->put("/master/customers/{$customer->id}", [
                'code' => 'CUST-001',
                'name' => 'Klien A Revisi',
                'type' => 'individual',
            ])
            ->assertSessionHasNoErrors();

        $customer->refresh();
        $this->assertSame('Klien A Revisi', $customer->name);
        $this->assertSame('individual', $customer->type->value);
    }

    public function test_customer_type_must_be_known(): void
    {
        $this->actingAs($this->admin())
            ->post('/master/customers', ['code' => 'CUST-002', 'name' => 'Klien B', 'type' => 'alien'])
            ->assertSessionHasErrors('type');
    }

    public function test_customer_can_be_soft_deleted(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/master/customers', ['code' => 'CUST-003', 'name' => 'Klien C', 'type' => 'company']);
        $customer = Customer::query()->where('code', 'CUST-003')->firstOrFail();

        $this->actingAs($admin)->delete("/master/customers/{$customer->id}")->assertSessionHasNoErrors();

        $this->assertSoftDeleted('customers', ['id' => $customer->id]);
    }

    // ── Supplier ────────────────────────────────────────────────────────

    public function test_supplier_can_be_created_with_each_type(): void
    {
        $admin = $this->admin();

        foreach (['supplier', 'subcontractor', 'foreman'] as $index => $type) {
            $this->actingAs($admin)
                ->post('/master/suppliers', [
                    'code' => 'SUP-'.$index,
                    'name' => 'Mitra '.$index,
                    'type' => $type,
                ])
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(3, Supplier::query()->count());
    }

    public function test_supplier_list_can_be_filtered_by_type(): void
    {
        $admin = $this->admin();
        Supplier::query()->create(['code' => 'S1', 'name' => 'Pemasok Satu', 'type' => 'supplier']);
        Supplier::query()->create(['code' => 'S2', 'name' => 'Subkon Dua', 'type' => 'subcontractor']);

        $response = $this->actingAs($admin)->get('/master/suppliers?type=subcontractor');

        $response->assertOk();
        $response->assertInertia(
            fn ($page) => $page
                ->where('filters.type', 'subcontractor')
                ->has('data.data', 1)
                ->where('data.data.0.code', 'S2'),
        );
    }

    // ── Unit & kategori ─────────────────────────────────────────────────

    public function test_unit_in_use_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $unit = Unit::query()->create(['code' => 'm2', 'name' => 'Meter persegi']);
        Item::query()->create(['code' => 'MAT-1', 'name' => 'Bata', 'type' => 'material', 'unit_id' => $unit->id]);

        $this->actingAs($admin)->delete("/master/units/{$unit->id}")->assertSessionHas('error');

        $this->assertNotSoftDeleted('units', ['id' => $unit->id]);
    }

    public function test_unused_unit_can_be_deleted(): void
    {
        $admin = $this->admin();
        $unit = Unit::query()->create(['code' => 'ls', 'name' => 'Lump sum']);

        $this->actingAs($admin)->delete("/master/units/{$unit->id}")->assertSessionHasNoErrors();

        $this->assertSoftDeleted('units', ['id' => $unit->id]);
    }

    public function test_category_in_use_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $category = ItemCategory::query()->create(['code' => 'STR', 'name' => 'Struktur']);
        Item::query()->create(['code' => 'MAT-2', 'name' => 'Besi', 'type' => 'material', 'item_category_id' => $category->id]);

        $this->actingAs($admin)->delete("/master/item-categories/{$category->id}")->assertSessionHas('error');

        $this->assertNotSoftDeleted('item_categories', ['id' => $category->id]);
    }

    // ── Item & uang ─────────────────────────────────────────────────────

    public function test_item_price_is_stored_as_fixed_scale_string(): void
    {
        $admin = $this->admin();
        $unit = Unit::query()->create(['code' => 'm2', 'name' => 'Meter persegi']);

        $this->actingAs($admin)
            ->post('/master/items', [
                'code' => 'MAT-100',
                'name' => 'Bata ringan 10 cm',
                'type' => 'material',
                'unit_id' => $unit->id,
                'base_price' => '177084',
            ])
            ->assertSessionHasNoErrors();

        $item = Item::query()->where('code', 'MAT-100')->firstOrFail();

        // String, bukan float — ADR-002.
        $this->assertIsString($item->base_price);
        $this->assertSame('177084.00', $item->base_price);
    }

    public function test_item_price_defaults_to_zero(): void
    {
        $this->actingAs($this->admin())
            ->post('/master/items', ['code' => 'MAT-101', 'name' => 'Tanpa harga', 'type' => 'material'])
            ->assertSessionHasNoErrors();

        $this->assertSame('0.00', Item::query()->where('code', 'MAT-101')->value('base_price'));
    }

    public function test_item_rejects_negative_price(): void
    {
        $this->actingAs($this->admin())
            ->post('/master/items', [
                'code' => 'MAT-102',
                'name' => 'Harga minus',
                'type' => 'material',
                'base_price' => '-1000',
            ])
            ->assertSessionHasErrors('base_price');
    }

    public function test_item_rejects_unknown_relations(): void
    {
        $this->actingAs($this->admin())
            ->post('/master/items', [
                'code' => 'MAT-103',
                'name' => 'Relasi ngawur',
                'type' => 'material',
                'unit_id' => 9999,
                'item_category_id' => 9999,
            ])
            ->assertSessionHasErrors(['unit_id', 'item_category_id']);
    }

    public function test_item_list_can_be_filtered_by_type(): void
    {
        $admin = $this->admin();
        Item::query()->create(['code' => 'A1', 'name' => 'Semen', 'type' => 'material']);
        Item::query()->create(['code' => 'A2', 'name' => 'Tukang batu', 'type' => 'labor']);

        $this->actingAs($admin)
            ->get('/master/items?type=labor')
            ->assertOk()
            ->assertInertia(
                fn ($page) => $page
                    ->has('data.data', 1)
                    ->where('data.data.0.code', 'A2'),
            );
    }
}
