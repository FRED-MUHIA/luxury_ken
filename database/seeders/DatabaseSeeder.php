<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\FlashSale;
use App\Models\Page;
use App\Models\Product;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@corelix.test'],
            ['name' => 'CORELIX Admin', 'phone' => '+254700000001', 'role' => 'admin', 'password' => Hash::make('Corelix@2024')]
        );

        User::updateOrCreate(
            ['email' => 'customer@corelix.test'],
            ['name' => 'Demo Customer', 'phone' => '+254700000002', 'role' => 'customer', 'password' => Hash::make('password')]
        );

        $categories = collect([
            ['Printers', 'Laser and ink tank printers for offices', 'https://images.unsplash.com/photo-1612815154858-60aa4c59eaa6?auto=format&fit=crop&w=900&q=80'],
            ['Laptops', 'Business, creator and gaming laptops', 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=900&q=80'],
            ['Desktops', 'Compact desktops and workstations', 'https://images.unsplash.com/photo-1593640408182-31c70c8268f5?auto=format&fit=crop&w=900&q=80'],
            ['Monitors', 'Professional displays and conferencing screens', 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?auto=format&fit=crop&w=900&q=80'],
            ['Networking', 'Routers, switches and wireless access points', 'https://images.unsplash.com/photo-1544197150-b99a580bb7a8?auto=format&fit=crop&w=900&q=80'],
            ['Storage', 'External drives, NAS and SSD upgrades', 'https://images.unsplash.com/photo-1597872200969-2b65d56bd16b?auto=format&fit=crop&w=900&q=80'],
            ['Gaming', 'Gaming accessories and performance gear', 'https://images.unsplash.com/photo-1542751371-adc38448a05e?auto=format&fit=crop&w=900&q=80'],
            ['Accessories', 'Keyboards, mice, docks, cables and webcams', 'https://images.unsplash.com/photo-1587829741301-dc798b83add3?auto=format&fit=crop&w=900&q=80'],
            ['Printer Consumables', 'Toners, ink bottles and cartridges', 'https://images.unsplash.com/photo-1603791440384-56cd371ee9a7?auto=format&fit=crop&w=900&q=80'],
        ])->mapWithKeys(fn ($item) => [
            Str::slug($item[0]) => Category::updateOrCreate(
                ['slug' => Str::slug($item[0])],
                ['name' => $item[0], 'description' => $item[1], 'image' => $item[2], 'featured' => true, 'status' => true]
            ),
        ]);

        $brandLogos = [
            'HP' => 'https://cdn.simpleicons.org/hp/0096D6',
            'Dell' => 'https://cdn.simpleicons.org/dell/0672CB',
            'Lenovo' => 'https://cdn.simpleicons.org/lenovo/E2231A',
            'Canon' => 'https://cdn.simpleicons.org/canon/CC0000',
            'Epson' => 'https://cdn.simpleicons.org/epson/003399',
            'Brother' => 'https://cdn.simpleicons.org/brother/0072BC',
            'Asus' => 'https://cdn.simpleicons.org/asus/000000',
            'Acer' => 'https://cdn.simpleicons.org/acer/83B81A',
            'Logitech' => 'https://cdn.simpleicons.org/logitech/00B8FC',
            'TP-Link' => 'https://cdn.simpleicons.org/tplink/4ACBD6',
        ];

        $brands = collect(array_keys($brandLogos))
            ->mapWithKeys(fn ($name) => [
                Str::slug($name) => Brand::updateOrCreate(
                    ['slug' => Str::slug($name)],
                    ['name' => $name, 'logo' => $brandLogos[$name], 'featured' => true, 'status' => true]
                ),
            ]);

        $products = [
            ['HP LaserJet Pro MFP 4103dw', 'Printers', 'HP', 'PRN-HP-4103DW', 74500, 68900, 18, 'printer', 4.8, 86],
            ['Canon PIXMA G640 Ink Tank', 'Printers', 'Canon', 'PRN-CAN-G640', 52500, 48900, 14, 'printer', 4.7, 71],
            ['Epson EcoTank L6490 A4 Wi-Fi', 'Printers', 'Epson', 'PRN-EPS-L6490', 64500, 59900, 20, 'printer', 4.6, 69],
            ['Brother DCP-L3560CDW Color Laser', 'Printers', 'Brother', 'PRN-BRO-3560', 91500, 84900, 9, 'printer', 4.5, 42],
            ['Dell Latitude 7450 Core Ultra 7', 'Laptops', 'Dell', 'LTP-DEL-7450', 212000, 198000, 12, 'laptop', 4.9, 58],
            ['Lenovo ThinkPad E16 Ryzen 7', 'Laptops', 'Lenovo', 'LTP-LEN-E16', 148000, 139500, 17, 'laptop', 4.7, 76],
            ['Asus TUF Gaming A15 RTX 4060', 'Gaming', 'Asus', 'GMG-ASU-A15', 196000, 184500, 7, 'gaming', 4.8, 49],
            ['Acer Aspire 5 Core i5 16GB', 'Laptops', 'Acer', 'LTP-ACE-A5', 98500, 91900, 21, 'laptop', 4.4, 93],
            ['HP ProDesk 400 G9 Desktop', 'Desktops', 'HP', 'DST-HP-400G9', 108000, 99900, 11, 'desktop', 4.6, 39],
            ['Dell OptiPlex 7010 Micro', 'Desktops', 'Dell', 'DST-DEL-7010', 122000, 114000, 10, 'desktop', 4.7, 51],
            ['Lenovo ThinkVision P24q-30 Monitor', 'Monitors', 'Lenovo', 'MON-LEN-P24Q', 54500, 49900, 28, 'monitor', 4.5, 64],
            ['TP-Link Archer AX73 Router', 'Networking', 'TP-Link', 'NET-TPL-AX73', 22500, 19900, 32, 'router', 4.6, 88],
            ['TP-Link JetStream 24-Port Switch', 'Networking', 'TP-Link', 'NET-TPL-SG2428', 41500, 37900, 13, 'switch', 4.5, 47],
            ['Samsung T7 Shield 2TB SSD', 'Storage', 'Asus', 'STR-SAM-T7-2TB', 28500, 25900, 23, 'storage', 4.8, 102],
            ['Logitech MX Keys S Combo', 'Accessories', 'Logitech', 'ACC-LOG-MXKEYS', 32500, 28900, 18, 'accessory', 4.9, 67],
            ['HP 207A Black Toner Cartridge', 'Printer Consumables', 'HP', 'CON-HP-207A-BLK', 15800, 14500, 42, 'toner', 4.5, 120],
        ];

        foreach ($products as $row) {
            [$name, $category, $brand, $sku, $price, $sale, $stock, $type, $rating, $sold] = $row;
            $product = Product::updateOrCreate(
                ['sku' => $sku],
                [
                    'category_id' => $categories[Str::slug($category)]->id,
                    'brand_id' => $brands[Str::slug($brand)]->id,
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'short_description' => "Premium {$category} solution for modern offices, backed by CORELIX support.",
                    'description' => "The {$name} is selected for dependable office productivity, fast setup and long-term value. Ideal for teams upgrading printers, workstations, networking and accessories from one trusted supplier.",
                    'price' => $price,
                    'sale_price' => $sale,
                    'stock_quantity' => $stock,
                    'average_rating' => $rating,
                    'sold_count' => $sold,
                    'product_type' => $type,
                    'featured' => $sold > 60,
                    'status' => 'active',
                    'published_at' => now(),
                ]
            );

            $seed = urlencode($type.' '.$brand);
            $product->images()->delete();
            $product->images()->createMany([
                ['image_path' => "https://source.unsplash.com/900x700/?{$seed}", 'alt_text' => $name, 'is_primary' => true, 'sort_order' => 0],
                ['image_path' => "https://source.unsplash.com/900x700/?office,{$seed}", 'alt_text' => $name.' detail', 'sort_order' => 1],
            ]);
            $product->specifications()->delete();
            $product->specifications()->createMany([
                ['attribute' => 'SKU', 'value' => $sku, 'sort_order' => 0],
                ['attribute' => 'Brand', 'value' => $brand, 'sort_order' => 1],
                ['attribute' => 'Warranty', 'value' => '12 months local warranty', 'sort_order' => 2],
                ['attribute' => 'Availability', 'value' => $stock > 0 ? 'Ready for dispatch' : 'Back order', 'sort_order' => 3],
            ]);
        }

        foreach ([
            ['title' => 'Office Print Week', 'subtitle' => 'Save on HP, Canon and Epson printer bundles', 'image' => 'https://images.unsplash.com/photo-1516387938699-a93567ec168e?auto=format&fit=crop&w=1600&q=85', 'button_text' => 'Shop printers', 'button_url' => '/category/printers', 'placement' => 'home_hero', 'sort_order' => 1, 'active' => true],
            ['title' => 'Business Laptop Deals', 'subtitle' => 'Latitude, ThinkPad, Aspire and creator-ready notebooks', 'image' => 'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=1600&q=85', 'button_text' => 'Explore laptops', 'button_url' => '/category/laptops', 'placement' => 'home_hero', 'sort_order' => 2, 'active' => true],
            ['title' => 'Network The Whole Office', 'subtitle' => 'Routers, switches, storage and cabling for growing teams', 'image' => 'https://images.unsplash.com/photo-1558494949-ef010cbdcc31?auto=format&fit=crop&w=1600&q=85', 'button_text' => 'Build network', 'button_url' => '/category/networking', 'placement' => 'home_hero', 'sort_order' => 3, 'active' => true],
        ] as $banner) {
            Banner::updateOrCreate(['title' => $banner['title']], $banner);
        }

        Coupon::updateOrCreate(['code' => 'OFFICE10'], ['discount_type' => 'percent', 'discount_value' => 10, 'minimum_order' => 25000, 'usage_limit' => 500, 'active' => true, 'expires_at' => now()->addMonths(3)]);
        Coupon::updateOrCreate(['code' => 'TONER1500'], ['discount_type' => 'fixed', 'discount_value' => 1500, 'minimum_order' => 10000, 'usage_limit' => 300, 'active' => true, 'expires_at' => now()->addMonths(2)]);

        foreach ([
            ['name' => 'Grace Mwende', 'company' => 'Nairobi Legal Desk', 'avatar' => null, 'rating' => 5, 'message' => 'CORELIX helped us replace old printers and laptops without downtime. Quotes, delivery and setup were all handled quickly.', 'active' => true],
            ['name' => 'David Otieno', 'company' => 'Kisumu Creative Studio', 'avatar' => null, 'rating' => 5, 'message' => 'The product recommendations were practical, not oversold. Our network and storage upgrade has been solid.', 'active' => true],
        ] as $testimonial) {
            Testimonial::updateOrCreate(['name' => $testimonial['name']], $testimonial);
        }

        Page::updateOrCreate(['slug' => 'about-us'], ['title' => 'About CORELIX', 'body' => 'CORELIX is an office solution partner supplying printers, computers, networking, storage and accessories for growing teams.', 'published' => true]);
        Page::updateOrCreate(['slug' => 'shipping-information'], ['title' => 'Shipping Information', 'body' => 'Orders are confirmed by phone or email. Nairobi deliveries can be same day when stock is available; county deliveries are dispatched through trusted courier partners.', 'published' => true]);

        $offer = Product::where('sku', 'PRN-HP-4103DW')->first();
        if ($offer) {
            FlashSale::updateOrCreate(['product_id' => $offer->id], ['sale_price' => 66900, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(7), 'active' => true]);
        }

        Page::updateOrCreate(['slug' => 'deployment-notes'], ['title' => 'Deployment Notes', 'body' => 'Use PHP 8.3+, MySQL 8, Redis for cache/session/queue, HTTPS, scheduler and queue workers in production.', 'published' => true]);
    }
}
