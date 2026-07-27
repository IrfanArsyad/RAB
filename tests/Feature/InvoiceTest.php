<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Invoice\App\Models\Invoice;
use Modules\Invoice\App\Models\InvoiceItem;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * `refresh()` wajib: model hasil factory hanya memuat atribut yang di-insert,
     * sedangkan middleware TrackLastActivity membaca `last_login_at` dan
     * Model::shouldBeStrict() melempar MissingAttributeException untuk atribut
     * yang belum ter-hydrate.
     */
    private function admin(): User
    {
        return User::factory()->superAdmin()->create()->refresh();
    }

    private function guest(): User
    {
        return User::factory()->create()->refresh();
    }

    /**
     * Payload rincian: satu kategori berisi satu sub-kelompok dan satu item,
     * ditambah satu item lepas di level teratas.
     *
     * @return array<int, array<string, mixed>>
     */
    private function items(): array
    {
        return [
            ['uid' => 'c1', 'parent_uid' => null, 'type' => 'category', 'position' => 0, 'label' => 'Pekerjaan Persiapan'],
            ['uid' => 'i1', 'parent_uid' => 'c1', 'type' => 'item', 'position' => 0, 'label' => 'Pembersihan Lokasi', 'volume' => 20, 'unit' => 'm2', 'unit_price' => 30848],
            ['uid' => 'g1', 'parent_uid' => 'c1', 'type' => 'group', 'position' => 1, 'label' => 'Pondasi Batu Kali'],
            ['uid' => 'i2', 'parent_uid' => 'g1', 'type' => 'item', 'position' => 0, 'label' => 'Pasangan Batu Kali', 'volume' => 2, 'unit' => 'm3', 'unit_price' => 500000],
            ['uid' => 'i3', 'parent_uid' => null, 'type' => 'item', 'position' => 1, 'label' => 'Mob & Demob Alat', 'volume' => 1, 'unit' => 'ls', 'unit_price' => 2000000],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'code' => 'RAB-2024-001',
            'title' => 'Pembangunan Rumah Tinggal 2 Lantai',
            'client_name' => 'PT. Contoh Properti',
            'client_address' => null,
            'location' => 'Jakarta Selatan',
            'issue_date' => '2025-12-23',
            'discount_type' => 'amount',
            'discount_value' => 0,
            'tax_percent' => 0,
            'items' => $this->items(),
        ], $overrides);
    }

    public function test_index_requires_permission(): void
    {
        $this->actingAs($this->guest())->get('/invoices')->assertForbidden();
    }

    public function test_index_is_displayed_for_permitted_user(): void
    {
        $this->actingAs($this->admin())->get('/invoices')->assertOk();
    }

    public function test_invoice_is_created_with_nested_items(): void
    {
        $response = $this->actingAs($this->admin())->post('/invoices', $this->payload());

        $response->assertSessionHasNoErrors();

        $invoice = Invoice::query()->where('code', 'RAB-2024-001')->firstOrFail();
        $response->assertRedirect("/invoices/{$invoice->id}");

        $this->assertSame(5, InvoiceItem::query()->where('invoice_id', $invoice->id)->count());

        $category = InvoiceItem::query()->where('label', 'Pekerjaan Persiapan')->firstOrFail();
        $group = InvoiceItem::query()->where('label', 'Pondasi Batu Kali')->firstOrFail();
        $item = InvoiceItem::query()->where('label', 'Pasangan Batu Kali')->firstOrFail();

        $this->assertNull($category->parent_id);
        $this->assertSame($category->id, $group->parent_id);
        $this->assertSame($group->id, $item->parent_id);
    }

    public function test_amounts_roll_up_from_items_to_parents(): void
    {
        $this->actingAs($this->admin())->post('/invoices', $this->payload());

        $invoice = Invoice::query()->where('code', 'RAB-2024-001')->firstOrFail();

        // 20 x 30.848 = 616.960 ; 2 x 500.000 = 1.000.000 ; 1 x 2.000.000
        $this->assertSame(1_000_000.0, (float) InvoiceItem::query()->where('label', 'Pondasi Batu Kali')->value('amount'));
        $this->assertSame(1_616_960.0, (float) InvoiceItem::query()->where('label', 'Pekerjaan Persiapan')->value('amount'));
        $this->assertSame(3_616_960.0, (float) $invoice->subtotal);
        $this->assertSame(3_616_960.0, (float) $invoice->total);
    }

    public function test_discount_and_tax_are_applied_to_total(): void
    {
        $this->actingAs($this->admin())->post('/invoices', $this->payload([
            'discount_type' => 'percent',
            'discount_value' => 10,
            'tax_percent' => 11,
        ]));

        $invoice = Invoice::query()->where('code', 'RAB-2024-001')->firstOrFail();

        // subtotal 3.616.960 → diskon 10% = 361.696 → dasar 3.255.264 → PPN 11% = 358.079,04
        $this->assertSame(361_696.0, (float) $invoice->discount_amount);
        $this->assertSame(358_079.04, (float) $invoice->tax_amount);
        $this->assertSame(3_613_343.04, (float) $invoice->total);
    }

    public function test_discount_never_exceeds_subtotal(): void
    {
        $this->actingAs($this->admin())->post('/invoices', $this->payload([
            'discount_type' => 'amount',
            'discount_value' => 99_999_999,
        ]));

        $invoice = Invoice::query()->where('code', 'RAB-2024-001')->firstOrFail();

        $this->assertSame(3_616_960.0, (float) $invoice->discount_amount);
        $this->assertSame(0.0, (float) $invoice->total);
    }

    public function test_category_cannot_be_nested(): void
    {
        $items = $this->items();
        $items[] = ['uid' => 'c2', 'parent_uid' => 'c1', 'type' => 'category', 'position' => 2, 'label' => 'Kategori Bersarang'];

        $this->actingAs($this->admin())
            ->post('/invoices', $this->payload(['items' => $items]))
            ->assertSessionHasErrors('items.5.type');
    }

    public function test_item_cannot_have_children(): void
    {
        $items = $this->items();
        $items[] = ['uid' => 'i4', 'parent_uid' => 'i1', 'type' => 'item', 'position' => 0, 'label' => 'Anak dari item'];

        $this->actingAs($this->admin())
            ->post('/invoices', $this->payload(['items' => $items]))
            ->assertSessionHasErrors('items.5.parent_uid');
    }

    public function test_unknown_parent_is_rejected(): void
    {
        $items = $this->items();
        $items[1]['parent_uid'] = 'tidak-ada';

        $this->actingAs($this->admin())
            ->post('/invoices', $this->payload(['items' => $items]))
            ->assertSessionHasErrors('items.1.parent_uid');
    }

    /**
     * Request dari browser selalu membawa header X-Inertia, dan handler
     * exception di bootstrap/app.php sempat menangkap ValidationException di
     * cabang `default` sehingga berubah jadi halaman 500. Akibatnya form yang
     * kolomnya belum lengkap tampil sebagai "Kesalahan Server", bukan pesan
     * validasi di bawah kolomnya. Test tanpa header ini lolos, jadi headernya
     * wajib ikut dikirim.
     */
    public function test_validation_error_redirects_back_instead_of_rendering_error_page(): void
    {
        $response = $this->actingAs($this->admin())
            ->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => '1'])
            ->post('/invoices', $this->payload(['code' => '', 'title' => '']));

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['code', 'title']);
    }

    public function test_duplicate_code_is_rejected(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/invoices', $this->payload());

        $this->actingAs($admin)
            ->post('/invoices', $this->payload(['items' => []]))
            ->assertSessionHasErrors('code');
    }

    public function test_update_replaces_the_whole_breakdown(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/invoices', $this->payload());
        $invoice = Invoice::query()->where('code', 'RAB-2024-001')->firstOrFail();

        $this->actingAs($admin)->put("/invoices/{$invoice->id}", $this->payload([
            'title' => 'Judul Baru',
            'items' => [
                ['uid' => 'x1', 'parent_uid' => null, 'type' => 'item', 'position' => 0, 'label' => 'Item tunggal', 'volume' => 3, 'unit' => 'bh', 'unit_price' => 1000],
            ],
        ]))->assertSessionHasNoErrors();

        $invoice->refresh();

        $this->assertSame('Judul Baru', $invoice->title);
        $this->assertSame(1, InvoiceItem::query()->where('invoice_id', $invoice->id)->count());
        $this->assertSame(3_000.0, (float) $invoice->total);
    }

    public function test_invoice_can_be_deleted_along_with_items(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/invoices', $this->payload());
        $invoice = Invoice::query()->where('code', 'RAB-2024-001')->firstOrFail();

        $this->actingAs($admin)->delete("/invoices/{$invoice->id}")->assertRedirect('/invoices');

        $this->assertSoftDeleted('invoices', ['id' => $invoice->id]);
    }

    public function test_print_page_is_rendered(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/invoices', $this->payload());
        $invoice = Invoice::query()->where('code', 'RAB-2024-001')->firstOrFail();

        $this->actingAs($admin)->get("/invoices/{$invoice->id}/print")->assertOk();
    }
}
