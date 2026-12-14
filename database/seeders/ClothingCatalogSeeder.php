<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductSpecification;
use App\Models\PromotionalPoster;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

class ClothingCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categoryRows = [
            ['name' => 'Women', 'slug' => 'women', 'image' => '/images/products/luxury-womens-activewear.jpg', 'description' => 'Versatile layers and active essentials for women.', 'featured' => true],
            ['name' => 'Men', 'slug' => 'men', 'image' => '/images/products/luxury-mens-hoodie.jpg', 'description' => 'Comfortable everyday and performance pieces for men.', 'featured' => true],
            ['name' => 'Activewear', 'slug' => 'activewear', 'image' => '/images/banners/luxury-apparel-hero.jpg', 'description' => 'Performance layers for training, travel and everything between.', 'featured' => true],
            ['name' => 'Sweaters', 'slug' => 'sweaters', 'image' => '/images/products/luxury-knitwear.jpg', 'description' => 'Soft knits for cooler days and easy layering.', 'featured' => true],
            ['name' => 'Pants', 'slug' => 'pants', 'image' => '/images/products/luxury-womens-sweatpants.jpg', 'description' => 'Relaxed joggers, tights and versatile everyday pants.', 'featured' => true],
            ['name' => 'Tops', 'slug' => 'tops', 'image' => '/images/products/luxury-womens-activewear.jpg', 'description' => 'Easy tees, tanks and fitted training tops.', 'featured' => true],
            ['name' => 'Outerwear', 'slug' => 'outerwear', 'image' => '/images/products/luxury-womens-activewear.jpg', 'description' => 'Lightweight jackets and warm layers for changing weather.', 'featured' => true],
            ['name' => 'Accessories', 'slug' => 'accessories', 'image' => '/images/banners/luxury-apparel-gift.jpg', 'description' => 'Useful finishing touches for life on the move.', 'featured' => true],
        ];

        $categoryIds = [];
        foreach ($categoryRows as $row) {
            $category = Category::updateOrCreate(['slug' => $row['slug']], $row + ['status' => true]);
            $categoryIds[$row['slug']] = $category->id;
        }

        $apparelCategoryIds = array_values($categoryIds);
        Category::whereNotIn('id', $apparelCategoryIds)->update(['status' => false, 'featured' => false]);
        Product::whereNotIn('category_id', $apparelCategoryIds)->where('status', 'active')->update(['status' => 'archived']);

        $brand = Brand::updateOrCreate(
            ['slug' => 'luxury'],
            ['name' => 'LUXURY', 'logo' => null, 'featured' => true, 'status' => true]
        );
        Brand::where('id', '!=', $brand->id)->update(['featured' => false, 'status' => false]);

        $products = [
            ['sku' => 'LUX-ALP-JKT-01', 'slug' => 'alpine-performance-jacket', 'name' => 'Alpine Performance Jacket', 'category' => 'women', 'type' => 'jacket', 'price' => 12800, 'sale_price' => 10800, 'stock' => 24, 'image' => '/images/products/luxury-womens-activewear.jpg', 'alt' => 'Woman wearing a deep teal performance jacket and black leggings', 'short' => 'A light, layer-ready jacket with a clean athletic fit.', 'description' => 'Designed for early starts, cool walks and post-training plans. This soft technical layer has a comfortable stretch and a neat full-zip finish.', 'fit' => 'Close, flexible fit', 'color' => 'Alpine teal', 'sizes' => 'XS, S, M, L, XL'],
            ['sku' => 'LUX-SEA-HOOD-02', 'slug' => 'seaside-pullover-hoodie', 'name' => 'Seaside Pullover Hoodie', 'category' => 'men', 'type' => 'hoodie', 'price' => 9800, 'sale_price' => null, 'stock' => 18, 'image' => '/images/products/luxury-mens-hoodie.jpg', 'alt' => 'Man wearing a charcoal-green hooded sweatshirt and court shorts', 'short' => 'An easy, soft layer for slower mornings and long weekends.', 'description' => 'A relaxed everyday pullover in a soft midweight knit. Finished with a comfortable shape that layers easily through the week.', 'fit' => 'Relaxed fit', 'color' => 'Charcoal green', 'sizes' => 'S, M, L, XL, XXL'],
            ['sku' => 'LUX-RES-PANT-03', 'slug' => 'restore-straight-leg-sweatpant', 'name' => 'Restore Straight Leg Sweatpant', 'category' => 'pants', 'type' => 'sweatpants', 'price' => 7600, 'sale_price' => null, 'stock' => 32, 'image' => '/images/products/luxury-womens-sweatpants.jpg', 'alt' => 'Woman wearing relaxed gray straight-leg sweatpants', 'short' => 'A soft straight-leg silhouette made for all-day comfort.', 'description' => 'An easy pull-on pant with a soft hand feel and a relaxed straight leg. Built for travel days, rest days and everything between.', 'fit' => 'Relaxed straight leg', 'color' => 'Stone gray', 'sizes' => 'XS, S, M, L, XL'],
            ['sku' => 'LUX-SEA-PANT-04', 'slug' => 'seaside-everyday-sweatpant', 'name' => 'Seaside Everyday Sweatpant', 'category' => 'pants', 'type' => 'sweatpants', 'price' => 7200, 'sale_price' => null, 'stock' => 27, 'image' => '/images/products/luxury-mens-activewear.jpg', 'alt' => 'Forest green relaxed joggers styled with a matching pullover', 'short' => 'Your favorite soft jogger, with a little room to move.', 'description' => 'Soft, easy-wearing joggers with a tapered shape and an adjustable waist. Pair them with the matching Seaside layers.', 'fit' => 'Tapered relaxed fit', 'color' => 'Forest green', 'sizes' => 'S, M, L, XL, XXL'],
            ['sku' => 'LUX-RES-ZIP-05', 'slug' => 'restore-essential-full-zip', 'name' => 'Restore Essential Full Zip', 'category' => 'outerwear', 'type' => 'jacket', 'price' => 10400, 'sale_price' => null, 'stock' => 16, 'image' => '/images/products/luxury-womens-activewear.jpg', 'alt' => 'Teal full-zip jacket with performance leggings', 'short' => 'A versatile zip layer that works before and after a workout.', 'description' => 'A streamlined full-zip jacket with a soft stretch feel, secure pockets and an easy shape for everyday movement.', 'fit' => 'Athletic fit', 'color' => 'Deep teal', 'sizes' => 'XS, S, M, L, XL'],
            ['sku' => 'LUX-KNT-CREW-06', 'slug' => 'weekend-knit-crew', 'name' => 'Weekend Knit Crew', 'category' => 'sweaters', 'type' => 'sweater', 'price' => 11200, 'sale_price' => null, 'stock' => 14, 'image' => '/images/products/luxury-knitwear.jpg', 'alt' => 'Cream and taupe knit sweaters in a warm city setting', 'short' => 'A softly textured knit to reach for all season long.', 'description' => 'A cozy midweight crew with an easy drape and a soft textured finish. Made for cool evenings and relaxed weekends.', 'fit' => 'Easy fit', 'color' => 'Oatmeal', 'sizes' => 'XS, S, M, L, XL'],
            ['sku' => 'LUX-MEN-QZIP-07', 'slug' => 'everyday-quarter-zip', 'name' => 'Everyday Quarter Zip', 'category' => 'men', 'type' => 'pullover', 'price' => 9400, 'sale_price' => null, 'stock' => 20, 'image' => '/images/products/luxury-mens-activewear.jpg', 'alt' => 'Forest green quarter-zip pullover and joggers', 'short' => 'A smart-casual layer with a soft touch and a clean neckline.', 'description' => 'A versatile quarter-zip in a soft knit, with a comfortable athletic shape and understated everyday styling.', 'fit' => 'Regular fit', 'color' => 'Forest green', 'sizes' => 'S, M, L, XL, XXL'],
            ['sku' => 'LUX-STU-LEGG-08', 'slug' => 'studio-high-rise-legging', 'name' => 'Studio High-Rise Legging', 'category' => 'activewear', 'type' => 'leggings', 'price' => 6800, 'sale_price' => null, 'stock' => 36, 'image' => '/images/products/luxury-womens-activewear.jpg', 'alt' => 'High-rise black training leggings with a teal jacket', 'short' => 'Smooth, supportive leggings for movement and everyday wear.', 'description' => 'High-rise leggings with a soft supportive feel, a smooth waistband and four-way stretch for studio sessions and daily plans.', 'fit' => 'High-rise, close fit', 'color' => 'Black', 'sizes' => 'XS, S, M, L, XL'],
            ['sku' => 'LUX-RIB-TANK-09', 'slug' => 'everyday-rib-tank', 'name' => 'Everyday Rib Tank', 'category' => 'tops', 'type' => 'tank top', 'price' => 3900, 'sale_price' => null, 'stock' => 28, 'image' => '/images/products/luxury-womens-activewear.jpg', 'alt' => 'Teal technical jacket layered over a black tank', 'short' => 'A soft ribbed essential for layering or wearing on its own.', 'description' => 'A breathable ribbed tank with a neat neckline and comfortable stretch. An easy base layer for training and everyday outfits.', 'fit' => 'Close fit', 'color' => 'Black', 'sizes' => 'XS, S, M, L, XL'],
            ['sku' => 'LUX-COURT-SHORT-10', 'slug' => 'court-day-short', 'name' => 'Court Day Short', 'category' => 'activewear', 'type' => 'shorts', 'price' => 5600, 'sale_price' => null, 'stock' => 21, 'image' => '/images/products/luxury-mens-hoodie.jpg', 'alt' => 'Forest green performance shorts styled for outdoor court sports', 'short' => 'Lightweight, easy shorts for court days and warm afternoons.', 'description' => 'Lightweight performance shorts with a comfortable elastic waist and easy movement through active days.', 'fit' => 'Relaxed athletic fit', 'color' => 'Forest green', 'sizes' => 'S, M, L, XL, XXL'],
            ['sku' => 'LUX-WEEK-TOTE-11', 'slug' => 'weekend-canvas-tote', 'name' => 'Weekend Canvas Tote', 'category' => 'accessories', 'type' => 'tote bag', 'price' => 2800, 'sale_price' => null, 'stock' => 42, 'image' => '/images/banners/luxury-apparel-gift.jpg', 'alt' => 'Canvas tote and matching pouch with a folded forest green layer', 'short' => 'A sturdy everyday tote with room for all the little things.', 'description' => 'A versatile canvas carryall for gym days, market runs and weekends away. Includes a matching drawstring pouch.', 'fit' => 'One size', 'color' => 'Natural canvas', 'sizes' => 'One size'],
        ];

        $productIds = [];
        foreach ($products as $item) {
            $product = Product::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'category_id' => $categoryIds[$item['category']],
                    'brand_id' => $brand->id,
                    'sku' => $item['sku'],
                    'name' => $item['name'],
                    'short_description' => $item['short'],
                    'description' => $item['description'],
                    'shipping_information' => 'Free delivery within Nairobi. County delivery options are shown at checkout.',
                    'price' => $item['price'],
                    'sale_price' => $item['sale_price'],
                    'stock_quantity' => $item['stock'],
                    'average_rating' => 0,
                    'product_type' => $item['type'],
                    'featured' => true,
                    'status' => 'active',
                    'published_at' => now(),
                ]
            );
            $productIds[] = $product->id;

            ProductImage::updateOrCreate(
                ['product_id' => $product->id, 'sort_order' => 0],
                ['image_path' => $item['image'], 'alt_text' => $item['alt'], 'is_primary' => true]
            );

            ProductSpecification::where('product_id', $product->id)->delete();
            foreach ([
                ['Collection', 'LUXURY'],
                ['Fit', $item['fit']],
                ['Color', $item['color']],
                ['Available sizes', $item['sizes']],
                ['Fabric', 'Soft performance blend'],
                ['Care', 'Machine wash cold; hang to dry'],
            ] as $order => [$attribute, $value]) {
                ProductSpecification::create([
                    'product_id' => $product->id,
                    'attribute' => $attribute,
                    'value' => $value,
                    'sort_order' => $order,
                ]);
            }
        }

        Banner::where('placement', 'home_hero')->update(['active' => false]);
        PromotionalPoster::where('active', true)->update(['active' => false]);
        foreach ([
            ['title' => 'All About Alpine', 'subtitle' => 'New season · Performance layers', 'image' => '/images/banners/luxury-apparel-hero.jpg', 'button_text' => 'Shop activewear', 'button_url' => '/category/activewear'],
            ['title' => 'The Season’s Best Sweaters', 'subtitle' => 'Soft knits for slower days', 'image' => '/images/products/luxury-knitwear.jpg', 'button_text' => 'Shop sweaters', 'button_url' => '/category/sweaters'],
            ['title' => 'Easy Layers, Every Day', 'subtitle' => 'Comfort made to move with you', 'image' => '/images/products/luxury-mens-activewear.jpg', 'button_text' => 'Shop men', 'button_url' => '/category/men'],
        ] as $index => $banner) {
            Banner::updateOrCreate(
                ['title' => $banner['title']],
                $banner + ['placement' => 'home_hero', 'sort_order' => $index, 'active' => true]
            );
        }

        $builder = SiteSetting::pageBuilder();
        $builder['header'] = array_replace($builder['header'], [
            'logo' => '',
            'favicon' => '',
            'topbar_text' => 'Comfort, considered. Made for every day.',
            'phone_label' => 'Talk to our team',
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
        ]);
        $bestSellerSlugs = [
            'alpine-performance-jacket',
            'seaside-pullover-hoodie',
            'restore-straight-leg-sweatpant',
            'seaside-everyday-sweatpant',
            'weekend-knit-crew',
        ];
        $bestSellerIds = Product::whereIn('slug', $bestSellerSlugs)->get()->keyBy('slug');
        $bestSellerIds = collect($bestSellerSlugs)->map(fn ($slug) => $bestSellerIds->get($slug)?->id)->filter()->values()->all();

        $builder['home'] = array_replace($builder['home'], [
            'hero_title' => 'All about feeling good.',
            'hero_subtitle' => 'Made to move with you',
            'hero_description' => 'Soft layers, considered fits and versatile essentials for wherever the day takes you.',
            'hero_button_text' => 'Shop the collection',
            'featured_categories_title' => 'Explore by category',
            'best_sellers_title' => 'Trending styles',
            'best_seller_product_ids' => $bestSellerIds,
            'offers_title' => 'Current offers',
            'new_arrivals_title' => 'Just landed',
        ]);
        $builder['footer'] = array_replace($builder['footer'], [
            'tagline' => 'Modern essentials',
            'description' => 'Comfortable layers and considered active essentials, made for the everyday.',
            'shop_title' => 'Explore',
            'shop_links' => [
                ['label' => 'Women', 'url' => '/category/women'],
                ['label' => 'Men', 'url' => '/category/men'],
                ['label' => 'Activewear', 'url' => '/category/activewear'],
                ['label' => 'Sweaters', 'url' => '/category/sweaters'],
                ['label' => 'Accessories', 'url' => '/category/accessories'],
            ],
        ]);
        SiteSetting::savePageBuilder($builder);
    }
}
