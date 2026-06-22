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
}
