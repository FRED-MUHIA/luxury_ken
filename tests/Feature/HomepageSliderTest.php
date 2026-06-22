<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HomepageSliderTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_add_and_update_a_homepage_slider(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $createResponse = $this->postJson('/api/admin/banners', [
            'title' => 'Printer Sale',
            'subtitle' => 'Save on office printers',
            'image' => '/uploads/banners/printer-sale.webp',
            'button_text' => 'Shop now',
            'button_url' => '/category/printers',
            'placement' => 'home_hero',
            'sort_order' => 1,
            'active' => true,
        ])->assertCreated()->assertJsonPath('title', 'Printer Sale');

        $bannerId = $createResponse->json('id');

        $this->putJson("/api/admin/banners/{$bannerId}", [
            'title' => 'Updated Printer Sale',
            'subtitle' => 'New printer offers',
            'image' => '/uploads/banners/updated-printer-sale.webp',
            'button_text' => 'View offers',
            'button_url' => '/shop?type=printer',
            'placement' => 'home_hero',
            'sort_order' => 0,
            'active' => true,
        ])->assertOk()
            ->assertJsonPath('title', 'Updated Printer Sale')
            ->assertJsonPath('subtitle', 'New printer offers');

        $this->assertDatabaseHas('banners', [
            'id' => $bannerId,
            'title' => 'Updated Printer Sale',
            'sort_order' => 0,
            'active' => true,
        ]);

        $this->getJson('/api/home')
            ->assertOk()
            ->assertJsonPath('banners.0.id', $bannerId)
            ->assertJsonPath('banners.0.title', 'Updated Printer Sale');
    }
}
