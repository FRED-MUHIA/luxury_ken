<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PageBuilderController extends Controller
{
    public function show()
    {
        return response()->json(SiteSetting::pageBuilder());
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'header' => ['required', 'array'],
            'header.logo' => ['nullable', 'string', 'max:2048'],
            'header.favicon' => ['nullable', 'string', 'max:2048'],
            'header.topbar_text' => ['required', 'string', 'max:255'],
            'header.phone_label' => ['required', 'string', 'max:80'],
            'header.phone' => ['required', 'string', 'max:40'],
            'header.search_placeholder' => ['required', 'string', 'max:160'],
            'header.tagline' => ['required', 'string', 'max:80'],
            'header.nav_links' => ['required', 'array', 'min:1'],
            'header.nav_links.*.label' => ['required', 'string', 'max:80'],
            'header.nav_links.*.url' => ['required', 'string', 'max:255'],
            'header.nav_links.*.icon' => ['nullable', 'string', 'max:120'],
            'header.nav_links.*.dropdown' => ['boolean'],
            'header.utility_links' => ['nullable', 'array', 'max:8'],
            'header.utility_links.*.label' => ['required', 'string', 'max:80'],
            'header.utility_links.*.url' => ['required', 'string', 'max:255'],
            'home' => ['required', 'array'],
            'home.hero_image' => ['nullable', 'string', 'max:2048'],
            'home.hero_content_override' => ['boolean'],
            'home.hero_title' => ['nullable', 'string', 'max:180'],
            'home.hero_subtitle' => ['required', 'string', 'max:120'],
            'home.hero_description' => ['nullable', 'string', 'max:500'],
            'home.hero_women_button_text' => ['nullable', 'string', 'max:80'],
            'home.hero_men_button_text' => ['nullable', 'string', 'max:80'],
            'home.hero_women_button_url' => ['nullable', 'string', 'max:255'],
            'home.hero_men_button_url' => ['nullable', 'string', 'max:255'],
            'home.hero_address' => ['required', 'string'],
            'home.hero_phone_label' => ['required', 'string', 'max:120'],
            'home.hero_button_text' => ['required', 'string', 'max:80'],
            'home.hero_features' => ['required', 'array', 'size:4'],
            'home.hero_features.*.label' => ['required', 'string', 'max:40'],
            'home.hero_features.*.icon' => ['required', 'string', 'max:120'],
            'home.featured_categories_title' => ['required', 'string', 'max:120'],
            'home.featured_categories_link' => ['required', 'string', 'max:80'],
            'home.best_sellers_title' => ['required', 'string', 'max:120'],
            'home.best_sellers_link' => ['required', 'string', 'max:80'],
            'home.best_sellers_url' => ['nullable', 'string', 'max:255'],
            'home.best_seller_product_ids' => ['nullable', 'array', 'max:4'],
            'home.best_seller_product_ids.*' => ['integer', 'distinct', 'exists:products,id'],
            'home.gift_image' => ['nullable', 'string', 'max:2048'],
            'home.gift_eyebrow' => ['nullable', 'string', 'max:120'],
            'home.gift_title' => ['nullable', 'string', 'max:180'],
            'home.gift_description' => ['nullable', 'string', 'max:500'],
            'home.gift_button_text' => ['nullable', 'string', 'max:80'],
            'home.gift_button_url' => ['nullable', 'string', 'max:255'],
            'home.editorial_cards' => ['nullable', 'array', 'max:4'],
            'home.editorial_cards.*.eyebrow' => ['nullable', 'string', 'max:120'],
            'home.editorial_cards.*.title' => ['required', 'string', 'max:180'],
            'home.editorial_cards.*.image' => ['nullable', 'string', 'max:2048'],
            'home.editorial_cards.*.url' => ['required', 'string', 'max:255'],
            'home.brand_title' => ['nullable', 'string', 'max:120'],
            'home.brand_cards' => ['nullable', 'array', 'max:8'],
            'home.brand_cards.*.label' => ['required', 'string', 'max:100'],
            'home.brand_cards.*.image' => ['nullable', 'string', 'max:2048'],
            'home.brand_cards.*.url' => ['required', 'string', 'max:255'],
            'home.offers_title' => ['required', 'string', 'max:120'],
            'home.offers_label' => ['required', 'string', 'max:120'],
            'home.offers_link_text' => ['nullable', 'string', 'max:80'],
            'home.offers_link_url' => ['nullable', 'string', 'max:255'],
            'home.new_arrivals_title' => ['required', 'string', 'max:120'],
            'home.new_arrivals_link' => ['required', 'string', 'max:80'],
            'home.new_arrivals_eyebrow' => ['nullable', 'string', 'max:120'],
            'home.new_arrivals_url' => ['nullable', 'string', 'max:255'],
            'home.colors_eyebrow' => ['nullable', 'string', 'max:120'],
            'home.colors_title' => ['nullable', 'string', 'max:120'],
            'home.closing_image' => ['nullable', 'string', 'max:2048'],
            'home.closing_overlay_image' => ['nullable', 'string', 'max:2048'],
            'home.closing_eyebrow' => ['nullable', 'string', 'max:120'],
            'home.closing_title' => ['nullable', 'string', 'max:180'],
            'home.closing_button_text' => ['nullable', 'string', 'max:80'],
            'home.closing_button_url' => ['nullable', 'string', 'max:255'],
            'footer' => ['required', 'array'],
            'footer.logo' => ['nullable', 'string', 'max:2048'],
            'footer.tagline' => ['required', 'string', 'max:80'],
            'footer.description' => ['required', 'string'],
            'footer.copyright_text' => ['nullable', 'string', 'max:180'],
            'footer.powered_by_text' => ['nullable', 'string', 'max:120'],
            'footer.powered_by_url' => ['nullable', 'string', 'max:255'],
            'footer.whatsapp_url' => ['nullable', 'string', 'max:255'],
            'footer.shop_title' => ['required', 'string', 'max:80'],
            'footer.shop_links' => ['required', 'array'],
            'footer.shop_links.*.label' => ['required', 'string', 'max:80'],
            'footer.shop_links.*.url' => ['required', 'string', 'max:255'],
            'footer.support_title' => ['required', 'string', 'max:80'],
            'footer.support_links' => ['required', 'array'],
            'footer.support_links.*.label' => ['required', 'string', 'max:80'],
            'footer.support_links.*.url' => ['required', 'string', 'max:255'],
            'footer.newsletter_title' => ['required', 'string', 'max:80'],
            'footer.newsletter_placeholder' => ['required', 'string', 'max:120'],
        ]);

        Cache::forget('home_page_data_v2');

        return response()->json(SiteSetting::savePageBuilder($data));
    }
}
