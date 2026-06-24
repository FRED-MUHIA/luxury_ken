<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSpecification;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@corelix.test'],
            [
                'name' => 'CORELIX Admin',
                'phone' => '+254700000001',
                'role' => 'admin',
                'password' => Hash::make('Corelix@2024'),
            ]
        );

        if (Category::count() > 0) {
            return;
        }

        $categories = [];
        foreach ([
            ['name' => 'Printers', 'slug' => 'printers', 'featured' => true],
            ['name' => 'Laptops', 'slug' => 'laptops', 'featured' => true],
            ['name' => 'Desktops', 'slug' => 'desktops', 'featured' => true],
            ['name' => 'Monitors', 'slug' => 'monitors', 'featured' => true],
            ['name' => 'Networking', 'slug' => 'networking', 'featured' => true],
            ['name' => 'Storage', 'slug' => 'storage', 'featured' => false],
            ['name' => 'Accessories', 'slug' => 'accessories', 'featured' => true],
            ['name' => 'Printer Consumables', 'slug' => 'printer-consumables', 'featured' => false],
        ] as $cat) {
            $categories[$cat['slug']] = Category::create($cat);
        }

        $brands = [];
        foreach ([
            ['name' => 'HP', 'slug' => 'hp', 'featured' => true],
            ['name' => 'Dell', 'slug' => 'dell', 'featured' => true],
            ['name' => 'Lenovo', 'slug' => 'lenovo', 'featured' => true],
            ['name' => 'Epson', 'slug' => 'epson', 'featured' => true],
            ['name' => 'Canon', 'slug' => 'canon', 'featured' => true],
            ['name' => 'Brother', 'slug' => 'brother', 'featured' => true],
            ['name' => 'Cisco', 'slug' => 'cisco', 'featured' => true],
            ['name' => 'Seagate', 'slug' => 'seagate', 'featured' => true],
            ['name' => 'Logitech', 'slug' => 'logitech', 'featured' => true],
            ['name' => 'Toshiba', 'slug' => 'toshiba', 'featured' => true],
        ] as $brand) {
            $brands[$brand['slug']] = Brand::create($brand);
        }

        $products = [
            ['category' => 'printers', 'brand' => 'hp', 'sku' => 'HP-LJ-M404DN', 'name' => 'HP LaserJet Pro M404dn', 'price' => 45000, 'sale_price' => 39999, 'stock' => 15, 'type' => 'printer', 'featured' => true, 'desc' => 'Fast, reliable mono laser printer for busy workgroups. Print up to 38 ppm, automatic duplex printing, and robust security features.', 'ship' => 'Delivery within 1-3 business days. Free delivery within Nairobi.'],

            ['category' => 'printers', 'brand' => 'epson', 'sku' => 'EP-L3210', 'name' => 'Epson L3210 EcoTank', 'price' => 22500, 'sale_price' => 19999, 'stock' => 25, 'type' => 'printer', 'featured' => true, 'desc' => 'Supertank inkjet printer with up to 4,500 pages black ink yield. Wi-Fi connectivity and low running cost.', 'ship' => 'Free delivery within Nairobi. Outside Nairobi delivery within 2-5 business days.'],

            ['category' => 'printers', 'brand' => 'canon', 'sku' => 'CN-GM2070', 'name' => 'Canon Maxify GX2070', 'price' => 38000, 'sale_price' => null, 'stock' => 8, 'type' => 'printer', 'featured' => false, 'desc' => 'High-capacity inkjet printer designed for high-volume printing with ultra-low cost per page.', 'ship' => 'Delivery within 1-3 business days.'],

            ['category' => 'laptops', 'brand' => 'dell', 'sku' => 'DL-LAT-5440', 'name' => 'Dell Latitude 5440', 'price' => 85000, 'sale_price' => 79999, 'stock' => 10, 'type' => 'laptop', 'featured' => true, 'desc' => 'Intel Core i5-1335U, 16GB DDR5, 512GB SSD, 14" FHD display. Business-ready laptop with excellent battery life.', 'ship' => 'Free delivery within Nairobi. 1-year warranty included.'],

            ['category' => 'laptops', 'brand' => 'lenovo', 'sku' => 'LN-TP-X1C11', 'name' => 'Lenovo ThinkPad X1 Carbon Gen 11', 'price' => 165000, 'sale_price' => null, 'stock' => 3, 'type' => 'laptop', 'featured' => true, 'desc' => 'Intel Core i7-1365U, 32GB LPDDR5, 1TB SSD, 14" 2.8K OLED. Ultra-light premium business ultrabook.', 'ship' => 'Free delivery within Kenya. 3-year warranty.'],

            ['category' => 'laptops', 'brand' => 'hp', 'sku' => 'HP-ELITE-840', 'name' => 'HP EliteBook 840 G10', 'price' => 95000, 'sale_price' => 89999, 'stock' => 7, 'type' => 'laptop', 'featured' => false, 'desc' => 'Intel Core i5-1345U, 16GB RAM, 512GB SSD, 14" FHD. Premium business laptop with HP Sure Start security.', 'ship' => 'Delivery within 1-3 business days.'],

            ['category' => 'desktops', 'brand' => 'dell', 'sku' => 'DL-OPT-7010', 'name' => 'Dell OptiPlex 7010 Tower', 'price' => 55000, 'sale_price' => 49999, 'stock' => 5, 'type' => 'desktop', 'featured' => true, 'desc' => 'Intel Core i5-13500, 16GB DDR4, 512GB SSD, Windows 11 Pro. Powerful and secure desktop for business.', 'ship' => 'Free delivery. Setup available upon request.'],

            ['category' => 'desktops', 'brand' => 'lenovo', 'sku' => 'LN-THINK-M70T', 'name' => 'Lenovo ThinkCentre M70t', 'price' => 48000, 'sale_price' => null, 'stock' => 6, 'type' => 'desktop', 'featured' => false, 'desc' => 'Intel Core i5-12400, 8GB DDR4, 256GB SSD, Windows 11 Pro. Compact and reliable for everyday business tasks.', 'ship' => 'Delivery within 1-3 business days.'],

            ['category' => 'monitors', 'brand' => 'dell', 'sku' => 'DL-SE2423', 'name' => 'Dell 24" FHD Monitor SE2423', 'price' => 18500, 'sale_price' => 16500, 'stock' => 20, 'type' => 'monitor', 'featured' => true, 'desc' => '23.8" Full HD IPS panel, 75Hz, built-in speakers, HDMI and VGA ports. TÜV-certified for eye comfort.', 'ship' => 'Free delivery within Nairobi.'],

            ['category' => 'monitors', 'brand' => 'hp', 'sku' => 'HP-M27FW', 'name' => 'HP 27" FHD Monitor M27fw', 'price' => 28000, 'sale_price' => null, 'stock' => 12, 'type' => 'monitor', 'featured' => false, 'desc' => '27" Full HD IPS panel, ultra-slim design, 3-sided micro-edge display, AMD FreeSync.', 'ship' => 'Delivery within 1-3 business days.'],

            ['category' => 'networking', 'brand' => 'cisco', 'sku' => 'CS-RV260W', 'name' => 'Cisco RV260W Wireless VPN Router', 'price' => 32000, 'sale_price' => null, 'stock' => 4, 'type' => 'networking', 'featured' => true, 'desc' => 'Gigabit VPN router with wireless AC, dual WAN, and advanced security for small business.', 'ship' => 'Delivery within 1-3 business days.'],

            ['category' => 'networking', 'brand' => 'cisco', 'sku' => 'CS-SG250-24', 'name' => 'Cisco SG250-24 Smart Switch', 'price' => 45000, 'sale_price' => 41999, 'stock' => 6, 'type' => 'networking', 'featured' => false, 'desc' => '24-port Gigabit managed switch with VLAN, QoS, and PoE support for business networks.', 'ship' => 'Free delivery within Nairobi.'],

            ['category' => 'storage', 'brand' => 'seagate', 'sku' => 'SG-EXP-4TB', 'name' => 'Seagate Expansion 4TB External HDD', 'price' => 12500, 'sale_price' => 10999, 'stock' => 30, 'type' => 'storage', 'featured' => true, 'desc' => 'Portable 4TB external hard drive, USB 3.0, plug-and-play for Windows and Mac.', 'ship' => 'Free delivery within Nairobi.'],

            ['category' => 'storage', 'brand' => 'seagate', 'sku' => 'SG-BKUP-8TB', 'name' => 'Seagate Backup Plus Hub 8TB', 'price' => 22000, 'sale_price' => null, 'stock' => 8, 'type' => 'storage', 'featured' => false, 'desc' => '8TB desktop external hard drive with dual USB hub, automatic backup software included.', 'ship' => 'Delivery within 1-3 business days.'],

            ['category' => 'accessories', 'brand' => 'logitech', 'sku' => 'LG-MK270', 'name' => 'Logitech MK270 Wireless Keyboard & Mouse Combo', 'price' => 3200, 'sale_price' => null, 'stock' => 50, 'type' => 'accessory', 'featured' => true, 'desc' => 'Reliable wireless combo with 2-year battery life for keyboard, plug-and-play nano receiver.', 'ship' => 'Free delivery on orders over KES 5,000.'],

            ['category' => 'accessories', 'brand' => 'logitech', 'sku' => 'LG-C920', 'name' => 'Logitech C920 HD Pro Webcam', 'price' => 8500, 'sale_price' => 7499, 'stock' => 18, 'type' => 'accessory', 'featured' => false, 'desc' => 'Full HD 1080p webcam with autofocus, stereo audio, and wide-angle lens for professional video calls.', 'ship' => 'Delivery within 1-3 business days.'],

            ['category' => 'printer-consumables', 'brand' => 'hp', 'sku' => 'HP-30A', 'name' => 'HP 30A Black Toner Cartridge (CF230A)', 'price' => 8500, 'sale_price' => null, 'stock' => 40, 'type' => 'toner', 'featured' => false, 'desc' => 'Original HP 30A black toner. Yield: up to 1,600 pages. Compatible with HP LaserJet Pro M203 and M227 series.', 'ship' => 'Free delivery within Nairobi.'],

            ['category' => 'printer-consumables', 'brand' => 'canon', 'sku' => 'CN-054H', 'name' => 'Canon 054H High Yield Toner Cartridge Set', 'price' => 18500, 'sale_price' => 16999, 'stock' => 12, 'type' => 'toner', 'featured' => false, 'desc' => 'Set of 4 high-yield color toners (CMYK). Yield: up to 2,300 pages per cartridge. For Canon LBP674Cdw.', 'ship' => 'Delivery within 1-3 business days.'],
        ];

        foreach ($products as $i => $item) {
            $product = Product::create([
                'category_id' => $categories[$item['category']]->id,
                'brand_id' => $brands[$item['brand']]->id,
                'sku' => $item['sku'],
                'name' => $item['name'],
                'slug' => Str::slug($item['name']),
                'short_description' => $item['desc'],
                'description' => $item['desc']."\n\n".'Key features include high performance, reliability, and excellent build quality. Suitable for both home and office use.',
                'price' => $item['price'],
                'sale_price' => $item['sale_price'],
                'stock_quantity' => $item['stock'],
                'average_rating' => round(3.5 + (float) random_int(0, 15) / 10, 1),
                'sold_count' => random_int(5, 120),
                'product_type' => $item['type'],
                'featured' => $item['featured'],
                'status' => 'active',
                'published_at' => now(),
                'shipping_information' => $item['ship'],
            ]);

            ProductImage::create([
                'product_id' => $product->id,
                'image_path' => '/images/products/placeholder.svg',
                'alt_text' => $item['name'],
                'is_primary' => true,
                'sort_order' => 0,
            ]);

            $specs = [
                ['Brand', ucfirst($item['brand'])],
                ['Model', $item['sku']],
                ['Condition', 'New'],
                ['Warranty', '1 Year'],
            ];

            if ($item['type'] === 'laptop') {
                $specs[] = ['Memory', '16GB DDR5'];
                $specs[] = ['Storage', '512GB SSD'];
                $specs[] = ['Display', '14" FHD'];
            } elseif ($item['type'] === 'printer') {
                $specs[] = ['Print Speed', 'Up to 38 ppm'];
                $specs[] = ['Connectivity', 'USB, Wi-Fi'];
                $specs[] = ['Paper Size', 'A4, A5'];
            } elseif ($item['type'] === 'monitor') {
                $specs[] = ['Resolution', '1920 x 1080'];
                $specs[] = ['Refresh Rate', '75Hz'];
                $specs[] = ['Panel Type', 'IPS'];
            }

            foreach ($specs as $order => $spec) {
                ProductSpecification::create([
                    'product_id' => $product->id,
                    'attribute' => $spec[0],
                    'value' => $spec[1],
                    'sort_order' => $order,
                ]);
            }
        }

        Banner::insert([
            ['title' => 'Business Laptop Deals', 'subtitle' => 'Latitude, ThinkPad and EliteBook series', 'image' => '/images/banners/placeholder.svg', 'button_text' => 'Shop laptops', 'button_url' => '/category/laptops', 'placement' => 'home_hero', 'sort_order' => 0, 'active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'Printing Solutions', 'subtitle' => 'LaserJet, EcoTank and Maxify printers', 'image' => '/images/banners/placeholder.svg', 'button_text' => 'Browse printers', 'button_url' => '/category/printers', 'placement' => 'home_hero', 'sort_order' => 1, 'active' => true, 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'Networking Gear', 'subtitle' => 'Cisco switches, routers and accessories', 'image' => '/images/banners/placeholder.svg', 'button_text' => 'Shop networking', 'button_url' => '/category/networking', 'placement' => 'home_hero', 'sort_order' => 2, 'active' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);

        SiteSetting::updateOrCreate(
            ['key' => 'page_builder'],
            [
                'value' => [
                    'header' => [
                        'logo' => '',
                        'favicon' => '',
                        'topbar_text' => 'Official CORELIX Store - Bihi Towers',
                        'phone_label' => 'Call Us / Whatsapp:',
                        'phone' => '+254 700 123 456',
                        'search_placeholder' => 'Search printers, laptops, SKU, brand...',
                        'tagline' => 'Office Solutions',
                        'nav_links' => [
                            ['label' => 'Shop', 'url' => '/shop', 'icon' => 'fa-solid fa-store', 'dropdown' => false],
                            ['label' => 'Printers', 'url' => '/category/printers', 'icon' => 'fa-solid fa-print', 'dropdown' => true],
                            ['label' => 'Laptops', 'url' => '/category/laptops', 'icon' => 'fa-solid fa-laptop', 'dropdown' => true],
                            ['label' => 'Monitors', 'url' => '/category/monitors', 'icon' => 'fa-solid fa-tv', 'dropdown' => false],
                            ['label' => 'Accessories', 'url' => '/category/accessories', 'icon' => 'fa-solid fa-keyboard', 'dropdown' => true],
                            ['label' => 'Networking', 'url' => '/category/networking', 'icon' => 'fa-solid fa-network-wired', 'dropdown' => false],
                            ['label' => 'Storage', 'url' => '/category/storage', 'icon' => 'fa-solid fa-hard-drive', 'dropdown' => false],
                            ['label' => 'Toners & Ink', 'url' => '/category/printer-consumables', 'icon' => 'fa-solid fa-fill-drip', 'dropdown' => false],
                        ],
                    ],
                    'home' => [
                        'hero_subtitle' => 'BIHI TOWERS',
                        'hero_address' => 'along Moi Avenue, 5th Floor, Shop. No.9',
                        'hero_phone_label' => 'Call Us / Whatsapp Us:',
                        'hero_button_text' => 'Shop now',
                        'hero_features' => [
                            ['label' => 'Printers', 'icon' => 'fa-solid fa-print'],
                            ['label' => 'Laptops', 'icon' => 'fa-solid fa-laptop'],
                            ['label' => 'Networking', 'icon' => 'fa-solid fa-wifi'],
                            ['label' => 'Toners', 'icon' => 'fa-solid fa-fill-drip'],
                        ],
                        'featured_categories_title' => 'Featured Categories',
                        'featured_categories_link' => '/shop',
                        'best_sellers_title' => 'Best Selling Products',
                        'best_sellers_link' => '/shop?sort=best_selling',
                        'best_seller_product_ids' => [],
                        'offers_title' => 'Special Offers',
                        'offers_label' => 'Countdown promotions',
                        'new_arrivals_title' => 'New Arrivals',
                        'new_arrivals_link' => '/shop?sort=newest',
                    ],
                    'footer' => [
                        'tagline' => 'Office Solutions',
                        'description' => 'Printers, computers, laptops, networking, storage, gaming accessories and office electronics for teams that need dependable gear.',
                        'whatsapp_url' => 'https://wa.me/254700123456',
                        'shop_title' => 'Shop',
                        'shop_links' => [
                            ['label' => 'Printers', 'url' => '/category/printers'],
                            ['label' => 'Laptops', 'url' => '/category/laptops'],
                            ['label' => 'Desktops', 'url' => '/category/desktops'],
                            ['label' => 'Monitors', 'url' => '/category/monitors'],
                            ['label' => 'Accessories', 'url' => '/category/accessories'],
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
                ],
            ]
        );
    }
}
