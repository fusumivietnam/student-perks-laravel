<?php

namespace Tests\Feature;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsConsentTest extends TestCase
{
    use RefreshDatabase;

    public function test_analytics_is_absent_by_default(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="analytics-consent"', false);
    }

    public function test_analytics_requires_production_https_valid_id_and_published_privacy(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['services.ga4.enabled' => true, 'services.ga4.measurement_id' => 'G-TEST1234']);
        $this->get('https://localhost/')->assertOk()->assertDontSee('id="analytics-consent"', false);

        Page::create(['title' => 'Privacy', 'slug' => 'privacy', 'body' => 'Test policy', 'is_published' => true]);
        $this->get('http://localhost/')->assertOk()->assertDontSee('id="analytics-consent"', false);
        $this->get('https://localhost/search?q=private%40example.org')->assertOk()
            ->assertSee('data-measurement-id="G-TEST1234"', false)
            ->assertSee('data-page-location="https://localhost/search"', false)
            ->assertDontSee('googletagmanager.com');

        config(['services.ga4.measurement_id' => 'invalid']);
        $this->get('https://localhost/')->assertOk()->assertDontSee('id="analytics-consent"', false);
    }
}
