<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class SiteSetting extends Model
{
    protected $fillable = ['key', 'value'];

    protected $casts = ['value' => 'array'];

    public static function pageBuilder(): array
    {
        $stored = static::where('key', 'page_builder')->first()?->value ?? [];

        return static::mergePageBuilder($stored);
    }

    public static function savePageBuilder(array $value): array
    {
        $merged = static::mergePageBuilder(Arr::only($value, ['header', 'home', 'footer']));
        static::updateOrCreate(['key' => 'page_builder'], ['value' => $merged]);

        return $merged;
    }

    private static function mergePageBuilder(array $value): array
    {
        $merged = static::pageBuilderDefaults();

        foreach (['header', 'home', 'footer'] as $section) {
            $merged[$section] = array_replace($merged[$section], $value[$section] ?? []);
        }

        return $merged;
    }

    public static function pageBuilderDefaults(): array
    {
        return [
            'header' => [
                'logo' => '',
                'favicon' => '',
                'topbar_text' => 'Comfort, considered. Made for every day.',
                'phone_label' => 'Talk to our team',
                'phone' => '+254 700 123 456',
                'search_placeholder' => 'Search clothing, color, style...',
                'tagline' => 'Modern essentials',
                'nav_links' => [
                    ['label' => 'New', 'url' => '/shop?sort=newest', 'icon' => 'fa-solid fa-sparkles', 'dropdown' => false],
                    ['label' => 'Women', 'url' => '/category/women', 'icon' => 'fa-solid fa-person-dress', 'dropdown' => true],
                    ['label' => 'Men', 'url' => '/category/men', 'icon' => 'fa-solid fa-person', 'dropdown' => true],
                    ['label' => 'Activewear', 'url' => '/category/activewear', 'icon' => 'fa-solid fa-person-running', 'dropdown' => true],
                    ['label' => 'Sweaters', 'url' => '/category/sweaters', 'icon' => 'fa-solid fa-shirt', 'dropdown' => false],
                    ['label' => 'Accessories', 'url' => '/category/accessories', 'icon' => 'fa-solid fa-bag-shopping', 'dropdown' => false],
                    ['label' => 'Gifting', 'url' => '/category/accessories', 'icon' => 'fa-solid fa-gift', 'dropdown' => false],
                ],
            ],
            'home' => [
                'hero_title' => 'All about feeling good.',
                'hero_subtitle' => 'Made to move with you',
                'hero_description' => 'Soft layers, considered fits and versatile essentials for wherever the day takes you.',
                'hero_button_text' => 'Shop the collection',
                'featured_categories_title' => 'Explore by category',
                'featured_categories_link' => 'View all',
                'best_sellers_title' => 'Trending styles',
                'best_sellers_link' => 'Browse deals',
                'best_seller_product_ids' => [],
                'offers_title' => 'Special Offers',
                'offers_label' => 'Countdown promotions',
                'new_arrivals_title' => 'Just landed',
                'new_arrivals_link' => 'Newest stock',
            ],
            'footer' => [
                'tagline' => 'modern essentials',
                'description' => 'Comfortable layers and considered active essentials, made for the everyday.',
                'whatsapp_url' => 'https://wa.me/254700123456',
                'shop_title' => 'Shop',
                'shop_links' => [
                    ['label' => 'Women', 'url' => '/category/women'],
                    ['label' => 'Men', 'url' => '/category/men'],
                    ['label' => 'Activewear', 'url' => '/category/activewear'],
                ],
                'support_title' => 'Support',
                'support_links' => [
                    ['label' => 'Account', 'url' => '/account'],
                    ['label' => 'Cart', 'url' => '/cart'],
                    ['label' => 'Checkout', 'url' => '/checkout'],
                ],
                'newsletter_title' => 'Newsletter',
                'newsletter_placeholder' => 'Email address',
            ],
        ];
    }
}
