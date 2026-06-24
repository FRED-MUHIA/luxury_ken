<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PromotionalPosterTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_publish_a_promotional_poster_on_the_homepage(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $response = $this->postJson('/api/admin/promotional-posters', [
            'title' => 'June office deals',
            'image' => '/uploads/posters/june-office-deals.webp',
            'link_url' => '/shop',
            'starts_at' => now()->subHour()->toDateTimeString(),
            'ends_at' => now()->addWeek()->toDateTimeString(),
            'sort_order' => 2,
            'active' => true,
        ])->assertCreated()
            ->assertJsonPath('title', 'June office deals')
            ->assertJsonPath('image', '/uploads/posters/june-office-deals.webp');

        $this->getJson('/api/home')
            ->assertOk()
            ->assertJsonPath('special_offers.0.id', $response->json('id'))
            ->assertJsonPath('special_offers.0.image', '/uploads/posters/june-office-deals.webp')
            ->assertJsonMissingPath('special_offers.0.product');
    }
}
