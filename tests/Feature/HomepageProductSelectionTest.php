<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HomepageProductSelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_choose_and_order_best_selling_products(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $category = Category::create(['name' => 'Printers', 'slug' => 'printers']);
        $brand = Brand::create(['name' => 'Acme', 'slug' => 'acme']);
        $popular = $this->product($category, $brand, 'Popular Printer', 'POPULAR-001', 100);
        $selectedFirst = $this->product($category, $brand, 'Selected Printer', 'SELECTED-001', 1);

        $settings = SiteSetting::pageBuilderDefaults();
        $settings['home']['best_seller_product_ids'] = [$selectedFirst->id, $popular->id];

        $this->putJson('/api/admin/page-builder', $settings)
            ->assertOk()
            ->assertJsonPath('home.best_seller_product_ids.0', $selectedFirst->id)
            ->assertJsonPath('home.best_seller_product_ids.1', $popular->id);

        $this->getJson('/api/home')
            ->assertOk()
            ->assertJsonCount(2, 'best_sellers')
            ->assertJsonPath('best_sellers.0.id', $selectedFirst->id)
            ->assertJsonPath('best_sellers.1.id', $popular->id);
    }

    private function product(Category $category, Brand $brand, string $name, string $sku, int $sold): Product
    {
        return Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'sku' => $sku,
            'name' => $name,
            'slug' => str($name)->slug(),
            'price' => 25000,
            'stock_quantity' => 5,
            'sold_count' => $sold,
            'status' => 'active',
            'published_at' => now(),
        ]);
    }
}
