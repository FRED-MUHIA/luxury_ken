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
                'topbar_text' => 'Official CORELIX Store - Bihi Towers',
                'phone_label' => 'Call Us:',
                'phone' => '+254 700 123 456',
                'search_placeholder' => 'Search printers, laptops, SKU, brand...',
                'tagline' => 'Office Solutions',
                'nav_links' => [
                    ['label' => 'Shop', 'url' => '/shop', 'icon' => 'fa-solid fa-store', 'dropdown' => false],
                    ['label' => 'Printers', 'url' => '/category/printers', 'icon' => 'fa-solid fa-print', 'dropdown' => true],
                    ['label' => 'Laptops', 'url' => '/category/laptops', 'icon' => 'fa-solid fa-laptop', 'dropdown' => true],
                    ['label' => 'Desktops', 'url' => '/category/desktops', 'icon' => 'fa-solid fa-desktop', 'dropdown' => true],
                    ['label' => 'Monitors', 'url' => '/category/monitors', 'icon' => 'fa-solid fa-tv', 'dropdown' => false],
                    ['label' => 'Accessories', 'url' => '/category/accessories', 'icon' => 'fa-solid fa-keyboard', 'dropdown' => true],
                    ['label' => 'Networking', 'url' => '/category/networking', 'icon' => 'fa-solid fa-network-wired', 'dropdown' => false],
                    ['label' => 'Storage', 'url' => '/category/storage', 'icon' => 'fa-solid fa-hard-drive', 'dropdown' => false],
                    ['label' => 'Toners & Ink', 'url' => '/category/printer-consumables', 'icon' => 'fa-solid fa-fill-drip', 'dropdown' => false],
                ],
            ],
            'home' => [
                'hero_subtitle' => 'BIHI TOWERS',
                'hero_address' => "along Moi Avenue,\n5th Floor, Shop. No.9",
                'hero_phone_label' => 'Call Us/Whatsapp Us:',
                'hero_button_text' => 'Shop now',
                'hero_features' => [
                    ['label' => 'Printers', 'icon' => 'fa-solid fa-print'],
                    ['label' => 'Laptops', 'icon' => 'fa-solid fa-laptop'],
                    ['label' => 'Networking', 'icon' => 'fa-solid fa-wifi'],
                    ['label' => 'Toners', 'icon' => 'fa-solid fa-fill-drip'],
                ],
                'featured_categories_title' => 'Featured Categories',
                'featured_categories_link' => 'View all',
                'best_sellers_title' => 'Best Selling Products',
                'best_sellers_link' => 'Browse deals',
                'best_seller_product_ids' => [],
                'offers_title' => 'Special Offers',
                'offers_label' => 'Countdown promotions',
                'new_arrivals_title' => 'New Arrivals',
                'new_arrivals_link' => 'Newest stock',
            ],
            'footer' => [
                'tagline' => 'office solutions',
                'description' => 'Printers, computers, laptops, networking, storage, gaming accessories and office electronics for teams that need dependable gear.',
                'whatsapp_url' => 'https://wa.me/254700123456',
                'shop_title' => 'Shop',
                'shop_links' => [
                    ['label' => 'Printers', 'url' => '/category/printers'],
                    ['label' => 'Laptops', 'url' => '/category/laptops'],
                    ['label' => 'Networking', 'url' => '/category/networking'],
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
