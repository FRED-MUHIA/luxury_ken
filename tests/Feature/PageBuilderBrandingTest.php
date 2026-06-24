<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PageBuilderBrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_logo_and_favicon_files(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $uploadedPaths = [];
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        try {
            foreach (['logo.png', 'favicon.png'] as $filename) {
                $response = $this->post('/api/admin/uploads/images', [
                    'image' => UploadedFile::fake()->createWithContent($filename, $png),
                    'folder' => 'branding',
                ])->assertCreated();

                $path = $response->json('path');
                $uploadedPaths[] = public_path($path);

                $this->assertStringStartsWith('uploads/branding/', $path);
                $this->assertFileExists(public_path($path));
            }
        } finally {
            foreach ($uploadedPaths as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }
    }

    public function test_admin_can_upload_a_safe_svg_brand_logo(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><rect width="20" height="20" fill="#0b6ea8"/></svg>';
        $path = null;

        try {
            $response = $this->post('/api/admin/uploads/images', [
                'image' => UploadedFile::fake()->createWithContent('brand.svg', $svg),
                'folder' => 'brands',
            ])->assertCreated();

            $path = public_path($response->json('path'));
            $this->assertStringEndsWith('.svg', $path);
            $this->assertFileExists($path);
        } finally {
            if ($path && is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_svg_upload_rejects_executable_content(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';

        $this->post('/api/admin/uploads/images', [
            'image' => UploadedFile::fake()->createWithContent('unsafe.svg', $svg),
            'folder' => 'brands',
        ])->assertSessionHasErrors('image');
    }

    public function test_page_builder_changes_are_saved_across_all_sections(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $settings = SiteSetting::pageBuilderDefaults();
        $settings['header']['logo'] = '/uploads/branding/logo.png';
        $settings['header']['favicon'] = '/uploads/branding/favicon.png';
        $settings['header']['topbar_text'] = 'Updated top bar';
        $settings['home']['best_sellers_title'] = 'Popular Office Products';
        $settings['footer']['newsletter_title'] = 'Get Store Updates';

        $this->putJson('/api/admin/page-builder', $settings)
            ->assertOk()
            ->assertJsonPath('header.logo', '/uploads/branding/logo.png')
            ->assertJsonPath('header.favicon', '/uploads/branding/favicon.png')
            ->assertJsonPath('home.best_sellers_title', 'Popular Office Products')
            ->assertJsonPath('footer.newsletter_title', 'Get Store Updates');

        $this->getJson('/api/site-content')
            ->assertOk()
            ->assertJsonPath('header.topbar_text', 'Updated top bar')
            ->assertJsonPath('header.logo', '/uploads/branding/logo.png')
            ->assertJsonPath('header.favicon', '/uploads/branding/favicon.png')
            ->assertJsonPath('home.best_sellers_title', 'Popular Office Products')
            ->assertJsonPath('footer.newsletter_title', 'Get Store Updates');
    }

    public function test_navigation_links_are_published_exactly_as_configured(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));

        $settings = SiteSetting::pageBuilderDefaults();
        $settings['header']['nav_links'] = [
            ['label' => 'All Products', 'url' => '/shop', 'icon' => 'fa-solid fa-store', 'dropdown' => false],
            ['label' => 'Office Printers', 'url' => '/category/printers', 'icon' => 'fa-solid fa-print', 'dropdown' => false],
        ];

        $this->putJson('/api/admin/page-builder', $settings)
            ->assertOk()
            ->assertJsonCount(2, 'header.nav_links')
            ->assertJsonPath('header.nav_links.0.label', 'All Products')
            ->assertJsonPath('header.nav_links.1.label', 'Office Printers')
            ->assertJsonPath('header.nav_links.1.dropdown', false);

        $this->getJson('/api/site-content')
            ->assertOk()
            ->assertJsonCount(2, 'header.nav_links')
            ->assertJsonPath('header.nav_links.0.url', '/shop')
            ->assertJsonPath('header.nav_links.1.dropdown', false);
    }
}
