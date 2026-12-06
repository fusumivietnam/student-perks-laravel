<?php

namespace Tests\Feature;

use App\Filament\Pages\SiteSettings;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class BrandingSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_branding_images_render_and_missing_or_untrusted_paths_fall_back(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('branding/logo.png', 'logo');
        $disk->put('branding/icon.png', 'icon');
        $disk->put('branding/share.png', 'share');

        SiteSetting::updateOrCreate(['id' => 1], [
            ...SiteSetting::defaults(),
            'logo_path' => 'branding/logo.png',
            'favicon_path' => 'branding/icon.png',
            'og_image_path' => 'branding/share.png',
        ]);

        $this->get('/')->assertOk()
            ->assertSee('src="'.$disk->url('branding/logo.png').'"', false)
            ->assertSee('href="'.$disk->url('branding/icon.png').'"', false)
            ->assertSee('property="og:image"', false)
            ->assertSee('branding/share.png');

        $disk->delete(['branding/logo.png', 'branding/icon.png', 'branding/share.png']);
        $this->get('/')->assertOk()
            ->assertSee('favicon.svg')
            ->assertDontSee('branding/logo.png')
            ->assertDontSee('property="og:image"', false);
    }

    public function test_admin_can_upload_branding_media(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/0HcAAAAASUVORK5CYII=', true);

        Livewire::test(SiteSettings::class)
            ->set('data.logo_path', [UploadedFile::fake()->createWithContent('logo.png', $png)])
            ->call('save')
            ->assertHasNoErrors();

        $path = SiteSetting::findOrFail(1)->logo_path;
        $this->assertStringStartsWith('branding/', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_admin_cannot_save_svg_or_reference_unrelated_media(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Storage::disk('public')->put('brands/foreign.png', 'foreign image');
        SiteSetting::updateOrCreate(['id' => 1], SiteSetting::defaults());

        Livewire::test(SiteSettings::class)
            ->set('data.logo_path', [UploadedFile::fake()->createWithContent(
                'unsafe.svg',
                '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
            )])
            ->call('save')
            ->assertHasErrors(['data.logo_path']);

        Livewire::test(SiteSettings::class)
            ->set('data.logo_path', ['brands/foreign.png'])
            ->call('save')
            ->assertHasErrors(['data.logo_path']);

        $this->assertNull(SiteSetting::findOrFail(1)->logo_path);
        Storage::disk('public')->assertExists('brands/foreign.png');
    }

    public function test_branding_media_audit_includes_settings_without_deleting_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('branding/retained.png', 'retained');
        SiteSetting::updateOrCreate(['id' => 1], [
            ...SiteSetting::defaults(),
            'logo_path' => 'branding/missing.png',
            'favicon_path' => 'brands/foreign.png',
        ]);

        $this->artisan('media:audit')
            ->expectsOutputToContain('[MISSING]')
            ->expectsOutputToContain('[INVALID]')
            ->assertSuccessful();

        Storage::disk('public')->assertExists('branding/retained.png');
    }
}
