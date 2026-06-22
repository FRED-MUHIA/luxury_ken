<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\PosClient;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PosManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_pos_sale_tracks_tendered_cash_change_and_stock(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $product = $this->product(stock: 3);

        $payload = [
            'client' => ['name' => 'Walk-in Client'],
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 2,
                'price' => 10000,
            ]],
            'discount_total' => 1000,
            'sale_channel' => 'online',
            'payment_method' => 'cash',
            'payment_status' => 'paid',
            'amount_tendered' => 20000,
            'send_email' => false,
        ];

        $this->postJson('/api/admin/pos/checkout', $payload)
            ->assertCreated()
            ->assertJsonPath('invoice.subtotal', 20000)
            ->assertJsonPath('invoice.discount_total', 1000)
            ->assertJsonPath('invoice.total', 19000)
            ->assertJsonPath('invoice.sale_channel', 'online')
            ->assertJsonPath('invoice.amount_tendered', 20000)
            ->assertJsonPath('invoice.change_due', 1000);

        $this->assertEquals(1, $product->fresh()->stock_quantity);
        $this->assertEquals(2, $product->fresh()->sold_count);
        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'quantity' => 2,
            'total' => 20000,
        ]);
    }

    public function test_pos_rejects_duplicate_items_and_insufficient_cash(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $product = $this->product(stock: 2);
        $item = ['product_id' => $product->id, 'quantity' => 1, 'price' => 10000];

        $this->postJson('/api/admin/pos/checkout', [
            'client' => ['name' => 'Walk-in Client'],
            'items' => [$item, $item],
            'payment_method' => 'cash',
            'amount_tendered' => 20000,
            'send_email' => false,
        ])->assertUnprocessable()->assertJsonValidationErrors('items.0.product_id');

        $this->postJson('/api/admin/pos/checkout', [
            'client' => ['name' => 'Walk-in Client'],
            'items' => [$item],
            'payment_method' => 'cash',
            'amount_tendered' => 5000,
            'send_email' => false,
        ])->assertUnprocessable()->assertJsonPath('message', 'Amount tendered must cover the sale total.');

        $this->assertEquals(2, $product->fresh()->stock_quantity);
    }

    public function test_pos_search_and_client_selector_are_not_artificially_limited(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $product = $this->product(stock: 2);
        PosClient::create(['name' => 'Acme Buyer', 'email' => 'buyer@example.test']);
        PosClient::create(['name' => 'Contoso Buyer', 'phone' => '+254700000001']);

        $this->getJson('/api/admin/pos/products?q=Acme')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $product->id);

        $this->getJson('/api/admin/pos/clients?all=1')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonCount(2, 'data');
    }

    private function product(int $stock): Product
    {
        $category = Category::create(['name' => 'Printers', 'slug' => 'printers']);
        $brand = Brand::create(['name' => 'Acme', 'slug' => 'acme']);

        return Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'sku' => 'POS-001',
            'name' => 'Acme Office Printer',
            'slug' => 'acme-office-printer',
            'price' => 10000,
            'stock_quantity' => $stock,
            'status' => 'active',
            'published_at' => now(),
        ]);
    }
}
