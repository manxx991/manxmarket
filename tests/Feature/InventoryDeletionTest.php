<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\WholesaleRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InventoryDeletionTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('product_assets');
        Storage::fake('public');
        $this->owner = User::factory()->create(['role' => 'owner', 'is_active' => 1]);
        $this->actingAs($this->owner);
        $this->product = Product::create([
            'sku' => 'DELETE-01', 'name' => 'Produk Uji Hapus', 'unit' => 'pcs',
            'cost_price' => 6000, 'retail_price' => 10000,
            'stock' => 10, 'min_stock' => 2, 'is_active' => 1,
        ]);
    }

    public function test_deletion_controls_are_rendered_with_escaped_names_and_named_routes(): void
    {
        $name = 'Produk O\'Brien "besar" <img src=x onerror=alert(1)>';
        $this->product->update(['name' => $name]);
        $category = Category::create(['name' => $name, 'slug' => 'kategori-berkutip']);
        $this->get('/inventory')->assertOk()
            ->assertSee('data-delete-type="product"', false)
            ->assertSee('data-delete-name="'.e($name).'"', false)
            ->assertSee('data-delete-url="'.route('inventory.deleteProduct', $this->product->id).'"', false);
        $this->get('/inventory?tab=categories')->assertOk()
            ->assertSee('data-delete-type="category"', false)
            ->assertSee('data-delete-name="'.e($name).'"', false)
            ->assertSee('data-delete-url="'.route('inventory.deleteCategory', $category->id).'"', false);
    }

    public function test_empty_categories_view_explains_how_to_add_a_category(): void
    {
        $this->get('/inventory?tab=categories')->assertOk()->assertSee('Belum ada kategori.');
    }

    public function test_deletion_permissions_follow_inventory_roles(): void
    {
        foreach (['kasir', 'pembeli'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'is_active' => 1]));
            $this->deleteJson('/api/inventory/product/'.$this->product->id)->assertForbidden();
            $this->deleteJson('/api/inventory/category/999')->assertForbidden();
        }
        $this->assertTrue($this->product->fresh()->is_active);
        $warehouse = User::factory()->create(['role' => 'gudang', 'is_active' => 1]);
        $category = Category::create(['name' => 'Kosong', 'slug' => 'kosong']);
        $this->actingAs($warehouse)->deleteJson('/api/inventory/product/'.$this->product->id)->assertOk();
        $this->deleteJson('/api/inventory/category/'.$category->id)->assertOk();
        $this->assertFalse($this->product->fresh()->is_active);
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_guest_and_inactive_accounts_cannot_delete(): void
    {
        auth()->logout();
        $this->deleteJson('/api/inventory/product/'.$this->product->id)->assertUnauthorized();
        $this->deleteJson('/api/inventory/category/999')->assertUnauthorized();
        foreach (['product', 'category'] as $type) {
            $this->actingAs(User::factory()->create(['role' => 'owner', 'is_active' => 0]));
            $this->deleteJson('/api/inventory/'.$type.'/'.$this->product->id)->assertForbidden();
        }
        $this->assertTrue($this->product->fresh()->is_active);
    }

    public function test_missing_invalid_or_already_deleted_records_return_not_found(): void
    {
        foreach (['product', 'category'] as $type) {
            foreach (['999999', 'invalid', '1oops', '-1'] as $id) {
                $this->deleteJson('/api/inventory/'.$type.'/'.$id)->assertNotFound();
            }
        }
        $this->deleteJson('/api/inventory/product/'.$this->product->id)->assertOk();
        $this->deleteJson('/api/inventory/product/'.$this->product->id)->assertNotFound()->assertJson(['success' => false]);
        $category = Category::create(['name' => 'Kosong', 'slug' => 'kosong']);
        $this->deleteJson('/api/inventory/category/'.$category->id)->assertOk();
        $this->deleteJson('/api/inventory/category/'.$category->id)->assertNotFound()->assertJson(['success' => false]);
        $this->assertDatabaseCount('products', 1);
    }

    public function test_delete_endpoints_require_csrf_outside_test_mode(): void
    {
        $this->app->detectEnvironment(static fn () => 'local');
        try {
            $this->deleteJson('/api/inventory/product/'.$this->product->id)->assertStatus(419);
            $this->deleteJson('/api/inventory/category/999')->assertStatus(419);
            $this->assertTrue($this->product->fresh()->is_active);
        } finally {
            $this->app->detectEnvironment(static fn () => 'testing');
        }
    }

    public function test_delete_endpoints_reject_invalid_csrf_tokens_without_changing_records(): void
    {
        $category = Category::create(['name' => 'Kategori CSRF', 'slug' => 'kategori-csrf']);
        $this->app->detectEnvironment(static fn () => 'local');
        try {
            $this->withSession(['_token' => 'expected-delete-token']);
            $this->deleteJson('/api/inventory/product/'.$this->product->id, [], ['X-CSRF-TOKEN' => 'invalid-token'])->assertStatus(419);
            $this->deleteJson('/api/inventory/category/'.$category->id, [], ['X-CSRF-TOKEN' => 'invalid-token'])->assertStatus(419);
            $this->assertTrue($this->product->fresh()->is_active);
            $this->assertDatabaseHas('categories', ['id' => $category->id]);
        } finally {
            $this->app->detectEnvironment(static fn () => 'testing');
        }
    }

    public function test_delete_endpoints_accept_valid_session_csrf_tokens_outside_test_mode(): void
    {
        $category = Category::create(['name' => 'Kategori CSRF', 'slug' => 'kategori-csrf']);
        $this->app->detectEnvironment(static fn () => 'local');
        try {
            $this->withSession(['_token' => 'expected-delete-token']);
            $this->deleteJson('/api/inventory/product/'.$this->product->id, [], ['X-CSRF-TOKEN' => 'expected-delete-token'])->assertOk();
            $this->deleteJson('/api/inventory/category/'.$category->id, [], ['X-CSRF-TOKEN' => 'expected-delete-token'])->assertOk();
            $this->assertFalse($this->product->fresh()->is_active);
            $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        } finally {
            $this->app->detectEnvironment(static fn () => 'testing');
        }
    }

    public function test_archived_product_preserves_receipt_stock_history_and_void_restock(): void
    {
        $sale = $this->postJson('/api/pos/checkout', [
            'items' => [['product_id' => $this->product->id, 'qty' => 2]],
            'payment_method' => 'qris',
        ])->assertOk();
        $transactionId = $sale->json('transaction_id');
        $this->deleteJson('/api/inventory/product/'.$this->product->id)->assertOk();
        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $transactionId, 'product_id' => $this->product->id,
            'sku_snapshot' => 'DELETE-01', 'qty' => 2,
        ]);
        $this->getJson('/api/transactions/'.$transactionId)->assertOk()->assertSee('DELETE-01');
        $this->getJson('/api/inventory/'.$this->product->id.'/history')->assertOk()
            ->assertJsonPath('product.stock', 8)->assertJsonCount(1, 'movements');
        $this->postJson('/api/transactions/void', [
            'transaction_id' => $transactionId, 'void_reason' => 'Pembatalan transaksi uji hapus',
        ])->assertOk();
        $this->assertDatabaseHas('products', ['id' => $this->product->id, 'stock' => 10, 'is_active' => 0]);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $this->product->id, 'movement_type' => 'void_return']);
    }

    public function test_category_delete_rolls_back_detachment_if_deletion_fails(): void
    {
        $category = Category::create(['name' => 'Rollback', 'slug' => 'rollback']);
        $this->product->update(['category_id' => $category->id]);
        $dispatcher = Category::getEventDispatcher();
        Category::setEventDispatcher(clone $dispatcher);
        Category::deleting(static function () {
            throw new \RuntimeException('Simulated category deletion failure.');
        });
        try {
            $this->deleteJson('/api/inventory/category/'.$category->id)->assertStatus(500);
        } finally {
            Category::setEventDispatcher($dispatcher);
        }
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('products', ['id' => $this->product->id, 'category_id' => $category->id]);
    }

    public function test_archived_product_cannot_be_checked_out(): void
    {
        $this->deleteJson('/api/inventory/product/'.$this->product->id)->assertOk();
        $this->postJson('/api/pos/checkout', [
            'items' => [['product_id' => $this->product->id, 'qty' => 1]],
            'payment_method' => 'qris',
        ])->assertStatus(400);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertSame(10, $this->product->fresh()->stock);
    }

    public function test_archived_product_cannot_be_edited(): void
    {
        $this->deleteJson('/api/inventory/product/'.$this->product->id)->assertOk();
        $this->postJson('/api/inventory/product', [
            'id' => $this->product->id, 'sku' => 'DELETE-CHANGED',
            'name' => 'Tidak boleh disimpan', 'retail_price' => 1,
        ])->assertNotFound();
        $this->assertDatabaseHas('products', [
            'id' => $this->product->id, 'sku' => 'DELETE-01',
            'name' => 'Produk Uji Hapus', 'retail_price' => 10000, 'is_active' => 0,
        ]);
    }

    public function test_archived_product_cannot_receive_stock_adjustment(): void
    {
        $this->deleteJson('/api/inventory/product/'.$this->product->id)->assertOk();
        $this->postJson('/api/inventory/adjust-stock', [
            'product_id' => $this->product->id, 'qty_change' => 5,
            'movement_type' => 'in', 'notes' => 'Klien kedaluwarsa',
        ])->assertStatus(400);
        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_archived_product_cannot_receive_physical_stock_changes(): void
    {
        $this->deleteJson('/api/inventory/product/'.$this->product->id)->assertOk();
        $this->postJson('/api/inventory/set-physical-stock', [
            'product_id' => $this->product->id, 'new_stock' => 99, 'notes' => 'Klien kedaluwarsa',
        ])->assertStatus(400);
        $this->assertSame(10, $this->product->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_deleting_category_keeps_active_and_archived_products_as_uncategorized(): void
    {
        $category = Category::create(['name' => 'Kategori Uji Hapus', 'slug' => 'kategori-uji-hapus']);
        $this->product->update(['category_id' => $category->id]);
        $archived = Product::create([
            'sku' => 'DELETE-OLD', 'name' => 'Produk Arsip', 'category_id' => $category->id,
            'is_active' => 0, 'stock' => 7, 'retail_price' => 12000,
        ]);

        $this->deleteJson('/api/inventory/category/'.$category->id)
            ->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('products', [
            'id' => $this->product->id, 'category_id' => null, 'stock' => 10,
            'cost_price' => 6000, 'retail_price' => 10000, 'is_active' => 1,
        ]);
        $this->assertDatabaseHas('products', [
            'id' => $archived->id, 'category_id' => null, 'stock' => 7,
            'retail_price' => 12000, 'is_active' => 0,
        ]);
        $this->get('/inventory')->assertOk()->assertSee('Umum');
        $this->get('/inventory?tab=categories')->assertOk()->assertDontSee('Kategori Uji Hapus');
    }

    public function test_deleting_product_archives_it_without_removing_stock_history_rules_or_image(): void
    {
        $image = 'assets/produk/'.str_repeat('a', 40).'.png';
        Storage::disk('product_assets')->put($image, 'image fixture');
        $this->product->update(['image_path' => $image]);
        $movement = StockMovement::create([
            'product_id' => $this->product->id, 'user_id' => $this->owner->id,
            'movement_type' => 'in', 'qty_change' => 10,
            'stock_before' => 0, 'stock_after' => 10, 'notes' => 'Stok awal uji',
        ]);
        $rule = WholesaleRule::create([
            'product_id' => $this->product->id, 'rule_type' => 'per_item_qty',
            'min_qty' => 2, 'discount_type' => 'fixed_amount', 'discount_value' => 1000,
            'is_active' => 1,
        ]);

        $this->deleteJson('/api/inventory/product/'.$this->product->id)
            ->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('products', [
            'id' => $this->product->id, 'is_active' => 0, 'stock' => 10, 'image_path' => $image,
        ]);
        $this->assertDatabaseHas('stock_movements', ['id' => $movement->id]);
        $this->assertDatabaseHas('wholesale_rules', ['id' => $rule->id]);
        Storage::disk('product_assets')->assertExists($image);
        $this->get('/inventory')->assertOk()->assertDontSee('data-sku="DELETE-01"', false);
        $this->get('/pos')->assertOk()->assertDontSee('DELETE-01');
        $this->get('/portal')->assertOk()->assertDontSee('DELETE-01');
    }
}
