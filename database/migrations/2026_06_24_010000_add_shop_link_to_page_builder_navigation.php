<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $setting = DB::table('site_settings')->where('key', 'page_builder')->first();

        if (! $setting) {
            return;
        }

        $value = json_decode($setting->value, true) ?: [];
        $links = $value['header']['nav_links'] ?? [];

        $hasShopLink = collect($links)->contains(
            fn (array $link) => rtrim($link['url'] ?? '', '/') === '/shop'
        );

        if ($hasShopLink) {
            return;
        }

        array_unshift($links, [
            'label' => 'Shop',
            'url' => '/shop',
            'icon' => 'fa-solid fa-store',
            'dropdown' => false,
        ]);

        $value['header']['nav_links'] = $links;

        DB::table('site_settings')->where('id', $setting->id)->update([
            'value' => json_encode($value),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Keep administrator-managed navigation intact when rolling back.
    }
};
