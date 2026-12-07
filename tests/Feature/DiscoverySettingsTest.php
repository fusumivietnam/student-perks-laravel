<?php

namespace Tests\Feature;

use App\Filament\Pages\SiteSettings;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DiscoverySettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_prelaunch_policy_keeps_crawling_available_for_noindex(): void
    {
        SiteSetting::updateOrCreate(['id' => 1], [
            ...SiteSetting::defaults(),
            'indexing_enabled' => false,
        ]);

        $this->get('/')->assertOk()->assertSee('content="noindex,follow"', false);
        $this->get('/offers')->assertOk()->assertSee('content="noindex,follow"', false);
        $this->get('/robots.txt')->assertOk()
            ->assertSee('Allow: /')
            ->assertSee('Disallow: /admin')
            ->assertDontSee('Sitemap:');
        $this->get('/sitemap.xml')->assertNotFound()
            ->assertSee('content="noindex,nofollow"', false);
        $this->get('/offers/missing-offer')->assertNotFound()
            ->assertSee('content="noindex,nofollow"', false);
    }

    public function test_public_policy_retains_search_exclusions_and_sitemap(): void
    {
        SiteSetting::updateOrCreate(['id' => 1], [
            ...SiteSetting::defaults(),
            'block_ai_training' => true,
            'google_verification' => 'test_google-token',
            'bing_verification' => 'testBing123',
        ]);

        $this->get('/')->assertOk()
            ->assertSee('content="index,follow"', false)
            ->assertSee('name="google-site-verification" content="test_google-token"', false)
            ->assertSee('name="msvalidate.01" content="testBing123"', false);
        $this->get('/search?q=student')->assertOk()->assertSee('content="noindex,follow"', false);
        $this->get('/robots.txt')->assertOk()
            ->assertSee('User-agent: GPTBot')
            ->assertSee('User-agent: Google-Extended')
            ->assertSee('Sitemap:');
        $this->get('/sitemap.xml')->assertOk();
    }

    public function test_admin_verification_tokens_are_validated(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        Livewire::test(SiteSettings::class)
            ->set('data.google_verification', '<script>')
            ->call('save')
            ->assertHasErrors(['data.google_verification'])
            ->set('data.google_verification', 'valid_token-123')
            ->set('data.indexing_enabled', false)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('site_settings', [
            'id' => 1,
            'indexing_enabled' => false,
            'google_verification' => 'valid_token-123',
        ]);
    }
}
