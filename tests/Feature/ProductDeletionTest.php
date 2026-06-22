<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_delete_a_product_without_removing_historical_invoice_items(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $category = Category::create(['name' => 'Printers', 'slug' => 'printers']);
        $brand = Brand::create(['name' => 'Brother', 'slug' => 'brother']);
        $product = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'sku' => 'PRN-BRO-3560',
            'name' => 'Brother DCP-L3560CDW Color Laser',
            'slug' => 'brother-dcp-l3560cdw-color-laser',
            'price' => 84900,
            'stock_quantity' => 4,
            'status' => 'active',
            'published_at' => now(),
        ]);
        $order = Order::create([
            'order_number' => 'INV-DELETE-001',
            'full_name' => 'Historical Customer',
            'email' => 'customer@example.test',
            'phone' => '+254700000000',
            'address' => 'Nairobi',
            'city' => 'Nairobi',
            'subtotal' => 84900,
            'total' => 84900,
            'payment_method' => 'cash',
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'quantity' => 1,
            'price' => 84900,
            'total' => 84900,
        ]);

        $this->deleteJson("/api/admin/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Product deleted.');

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
        ]);
        $this->getJson("/api/products/{$product->slug}")->assertNotFound();
    }
}
