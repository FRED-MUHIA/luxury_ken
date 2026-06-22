<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminProductSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_search_products_and_paginate_the_results(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $printers = Category::create(['name' => 'Printers', 'slug' => 'printers']);
        $computers = Category::create(['name' => 'Computers', 'slug' => 'computers']);
        $acme = Brand::create(['name' => 'Acme', 'slug' => 'acme']);
        $contoso = Brand::create(['name' => 'Contoso', 'slug' => 'contoso']);

        $matchingProduct = Product::create([
            'category_id' => $printers->id,
            'brand_id' => $acme->id,
            'sku' => 'LASER-001',
            'name' => 'Office Laser Printer',
            'slug' => 'office-laser-printer',
            'price' => 25000,
            'stock_quantity' => 5,
            'status' => 'active',
        ]);

        Product::create([
            'category_id' => $computers->id,
            'brand_id' => $contoso->id,
            'sku' => 'DESKTOP-001',
            'name' => 'Business Desktop',
            'slug' => 'business-desktop',
            'price' => 65000,
            'stock_quantity' => 3,
            'status' => 'active',
        ]);

        $this->getJson('/api/admin/products?q=Laser&per_page=1')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('per_page', 1)
            ->assertJsonPath('data.0.id', $matchingProduct->id)
            ->assertJsonPath('data.0.brand.name', 'Acme')
            ->assertJsonPath('data.0.category.name', 'Printers');

        $this->getJson('/api/admin/products?all=1')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('last_page', 1);
    }

    public function test_non_admin_cannot_search_admin_products(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'customer']));

        $this->getJson('/api/admin/products?q=printer')->assertForbidden();
    }
}
