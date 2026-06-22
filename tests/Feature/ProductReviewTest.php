<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_create_and_update_a_star_rating_and_review(): void
    {
        $product = $this->product();
        $customer = User::factory()->create();
        Sanctum::actingAs($customer);

        $this->postJson('/api/reviews', [
            'product_id' => $product->id,
            'rating' => 5,
            'review' => 'Excellent quality and easy setup.',
        ])->assertCreated()
            ->assertJsonPath('rating', 5)
            ->assertJsonPath('user.id', $customer->id);

        $this->assertDatabaseHas('reviews', [
            'product_id' => $product->id,
            'user_id' => $customer->id,
            'rating' => 5,
            'approved' => true,
        ]);
        $this->assertEquals(5.0, (float) $product->fresh()->average_rating);

        $this->postJson('/api/reviews', [
            'product_id' => $product->id,
            'rating' => 3,
            'review' => 'Good, but delivery took longer than expected.',
        ])->assertOk()->assertJsonPath('rating', 3);

        $this->assertDatabaseCount('reviews', 1);
        $this->assertEquals(3.0, (float) $product->fresh()->average_rating);
    }

    public function test_product_page_only_returns_approved_reviews(): void
    {
        $product = $this->product();
        $approvedCustomer = User::factory()->create();
        $pendingCustomer = User::factory()->create();

        Review::create([
            'product_id' => $product->id,
            'user_id' => $approvedCustomer->id,
            'rating' => 5,
            'review' => 'Visible review',
            'approved' => true,
        ]);
        Review::create([
            'product_id' => $product->id,
            'user_id' => $pendingCustomer->id,
            'rating' => 1,
            'review' => 'Pending review',
            'approved' => false,
        ]);

        $this->getJson("/api/products/{$product->slug}")
            ->assertOk()
            ->assertJsonCount(1, 'product.reviews')
            ->assertJsonPath('product.reviews.0.review', 'Visible review');
    }

    public function test_customer_can_delete_their_review_and_rating_is_recalculated(): void
    {
        $product = $this->product();
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $review = Review::create([
            'product_id' => $product->id,
            'user_id' => $customer->id,
            'rating' => 2,
            'review' => 'Remove this review',
            'approved' => true,
        ]);
        Review::create([
            'product_id' => $product->id,
            'user_id' => $otherCustomer->id,
            'rating' => 5,
            'review' => 'Keep this review',
            'approved' => true,
        ]);
        $product->update(['average_rating' => 3.5]);

        Sanctum::actingAs($customer);
        $this->deleteJson("/api/reviews/{$review->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Review deleted.');

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
        $this->assertEquals(5.0, (float) $product->fresh()->average_rating);
    }

    public function test_admin_can_delete_any_review_but_other_customers_cannot(): void
    {
        $product = $this->product();
        $owner = User::factory()->create();
        $review = Review::create([
            'product_id' => $product->id,
            'user_id' => $owner->id,
            'rating' => 1,
            'review' => 'Unwanted review',
            'approved' => true,
        ]);

        Sanctum::actingAs(User::factory()->create());
        $this->deleteJson("/api/reviews/{$review->id}")->assertForbidden();

        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $this->deleteJson("/api/reviews/{$review->id}")->assertOk();

        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
        $this->assertEquals(0.0, (float) $product->fresh()->average_rating);
    }

    private function product(): Product
    {
        $category = Category::create(['name' => 'Printers', 'slug' => 'printers']);
        $brand = Brand::create(['name' => 'Acme', 'slug' => 'acme']);

        return Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'sku' => 'REVIEW-001',
            'name' => 'Reviewable Printer',
            'slug' => 'reviewable-printer',
            'price' => 25000,
            'stock_quantity' => 5,
            'status' => 'active',
            'published_at' => now(),
        ]);
    }
}
