<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductDetailTabsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_product_description_specifications_and_shipping_tabs(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $category = Category::create(['name' => 'Laptops', 'slug' => 'laptops']);
        $brand = Brand::create(['name' => 'Acme', 'slug' => 'acme']);
        $product = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'sku' => 'TAB-001',
            'name' => 'Office Laptop',
            'slug' => 'office-laptop',
            'price' => 75000,
            'stock_quantity' => 4,
            'status' => 'active',
            'published_at' => now(),
        ]);

        $this->putJson("/api/admin/products/{$product->id}", [
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'sku' => 'TAB-001',
            'name' => 'Office Laptop',
            'slug' => 'office-laptop',
            'short_description' => 'A dependable work laptop.',
            'description' => 'Updated description managed from the admin dashboard.',
            'shipping_information' => "Nairobi delivery in one business day.\nCounty delivery in two to four days.",
            'price' => 75000,
            'sale_price' => null,
            'stock_quantity' => 4,
            'product_type' => 'laptop',
            'featured' => false,
            'status' => 'active',
            'images' => [],
            'specifications' => [
                ['attribute' => 'Memory', 'value' => '16GB DDR5'],
                ['attribute' => 'Storage', 'value' => '512GB SSD'],
            ],
        ])->assertOk()
            ->assertJsonPath('description', 'Updated description managed from the admin dashboard.')
            ->assertJsonPath('shipping_information', "Nairobi delivery in one business day.\nCounty delivery in two to four days.")
            ->assertJsonCount(2, 'specifications');

        $this->getJson('/api/products/office-laptop')
            ->assertOk()
            ->assertJsonPath('product.description', 'Updated description managed from the admin dashboard.')
            ->assertJsonPath('product.shipping_information', "Nairobi delivery in one business day.\nCounty delivery in two to four days.")
            ->assertJsonPath('product.specifications.0.attribute', 'Memory')
            ->assertJsonPath('product.specifications.0.value', '16GB DDR5');
    }
}
