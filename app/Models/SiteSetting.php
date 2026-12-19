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
                'search_placeholder' => 'Search LUXURY',
                'tagline' => 'Modern essentials',
                'nav_links' => [
                    ['label' => 'New', 'url' => '/shop?sort=newest', 'icon' => 'fa-solid fa-sparkles', 'dropdown' => false],
                    ['label' => 'Women', 'url' => '/category/women', 'icon' => 'fa-solid fa-person-dress', 'dropdown' => false],
                    ['label' => 'Men', 'url' => '/category/men', 'icon' => 'fa-solid fa-person', 'dropdown' => false],
                    ['label' => 'Accessories', 'url' => '/category/accessories', 'icon' => 'fa-solid fa-bag-shopping', 'dropdown' => false],
                    ['label' => 'Gifting', 'url' => '/category/accessories', 'icon' => 'fa-solid fa-gift', 'dropdown' => false],
                    ['label' => 'Explore', 'url' => '/shop', 'icon' => 'fa-solid fa-compass', 'dropdown' => false],
                ],
                'utility_links' => [
                    ['label' => 'Sign Up', 'url' => '/account'],
                    ['label' => 'Talk to our team', 'url' => 'tel:+254700123456'],
                    ['label' => 'Gift Guide', 'url' => '/category/accessories'],
                ],
            ],
            'home' => [
                'usd_kes_rate' => 130.19,
                'hero_image' => '',
                'hero_content_override' => false,
                'hero_title' => 'New Arrivals',
                'hero_subtitle' => 'Made to move, made to unwind, and here just in time for the holidays.',
                'hero_description' => 'Made to move, made to unwind, and here just in time for the holidays.',
                'hero_address' => '',
                'hero_phone_label' => '',
                'hero_button_text' => 'Shop the collection',
                'hero_features' => [
                    ['label' => 'Women', 'icon' => 'fa-solid fa-person-dress'],
                    ['label' => 'Men', 'icon' => 'fa-solid fa-person'],
                    ['label' => 'Activewear', 'icon' => 'fa-solid fa-person-running'],
                    ['label' => 'Sweaters', 'icon' => 'fa-solid fa-shirt'],
                ],
                'hero_women_button_text' => 'Shop Women’s New',
                'hero_men_button_text' => 'Shop Men’s New',
                'hero_women_button_url' => '/category/women',
                'hero_men_button_url' => '/category/men',
                'gift_image' => '/images/banners/luxury-apparel-gift.jpg',
                'gift_eyebrow' => 'The seasonal gift edit',
                'gift_title' => 'Good things to give.',
                'gift_description' => 'Comfortable favorites for everyone on your list.',
                'gift_button_text' => 'Explore gift ideas',
                'gift_button_url' => '/category/accessories',
                'featured_categories_title' => 'Explore by category',
                'featured_categories_link' => 'View all',
                'best_sellers_title' => 'Trending styles',
                'best_sellers_link' => 'Browse deals',
                'best_sellers_url' => '/shop?sort=popular',
                'best_seller_product_ids' => [],
                'trending_category_ids' => null,
                'sale_image' => '',
                'sale_title' => 'EXTRA SALE 30% OFF',
                'sale_description' => 'What’s more, we do it right! A full administration printing background.',
                'sale_link_url' => '/shop?sort=popular',
                'sale_button_text' => 'SHOP NOW',
                'sale_countdown_label' => 'Sale ends at midnight',
                'marquee_text' => 'Find a fit for everyone',
                'editorial_cards' => [
                    ['eyebrow' => 'Made for your everyday', 'title' => 'The season’s best layers', 'image' => '', 'url' => '/category/women'],
                    ['eyebrow' => 'Comfort, wherever you go', 'title' => 'Made to keep moving', 'image' => '', 'url' => '/category/activewear'],
                ],
                'brand_title' => 'SHOP BY BRAND',
                'brand_cards' => [],
                'offers_title' => 'Special Offers',
                'offers_label' => 'Countdown promotions',
                'offers_link_text' => 'Shop everything',
                'offers_link_url' => '/shop',
                'new_arrivals_title' => 'Just landed',
                'new_arrivals_link' => 'Newest stock',
                'new_arrivals_eyebrow' => 'Fresh on the shelves',
                'new_arrivals_url' => '/shop?sort=newest',
                'new_arrival_product_ids' => [],
                'colors_eyebrow' => 'Find your shade',
                'colors_title' => 'Shop by color',
                'closing_image' => '',
                'closing_overlay_image' => '',
                'closing_eyebrow' => 'A new perspective on performance',
                'closing_title' => 'Move through your own way.',
                'closing_button_text' => 'Shop activewear',
                'closing_button_url' => '/category/activewear',
            ],
            'footer' => [
                'logo' => '',
                'tagline' => 'modern essentials',
                'description' => 'Comfortable layers and considered active essentials, made for the everyday.',
                'copyright_text' => 'LUXURY. All rights reserved.',
                'powered_by_text' => 'Powered by LUXURY',
                'powered_by_url' => '',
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
