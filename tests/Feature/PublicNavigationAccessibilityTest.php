<?php

namespace Tests\Feature;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicNavigationAccessibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_disclaimer_link_is_only_visible_when_its_page_is_published(): void
    {
        $disclaimer = Page::create([
            'title' => 'Disclaimer',
            'slug' => 'disclaimer',
            'body' => 'Partners determine eligibility and terms.',
            'is_published' => false,
        ]);

        $this->get('/')->assertOk()->assertDontSee('href="'.route('pages.show', 'disclaimer').'"', false);
        $this->get('/pages/disclaimer')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('/pages/disclaimer');

        $disclaimer->update(['is_published' => true]);

        $this->get('/')->assertOk()
            ->assertSee('href="'.route('pages.show', 'disclaimer').'"', false)
            ->assertSee('Disclaimer')
            ->assertSee('inline-flex min-h-11 items-center rounded-md font-semibold hover:text-brand-primary focus-visible:outline-2 focus-visible:outline-brand-primary', false);
        $this->get('/pages/disclaimer')->assertOk()->assertSee('Partners determine eligibility and terms.');
        $this->get('/sitemap.xml')->assertSee('/pages/disclaimer');
    }

    public function test_configured_required_pages_drive_footer_and_launch_gate(): void
    {
        config(['launch-pages.accessibility' => [
            'label' => 'Accessibility statement',
            'title' => 'Accessibility',
            'body' => 'Reviewed accessibility information.',
            'seo_description' => 'Accessibility information.',
        ]]);

        $this->artisan('launch:check')
            ->expectsOutputToContain('Published legal/information page missing: /pages/accessibility')
            ->assertExitCode(1);

        $this->get('/')->assertOk()
            ->assertDontSee('href="'.route('pages.show', 'accessibility').'"', false);

        Page::create([
            'title' => 'Accessibility',
            'slug' => 'accessibility',
            'body' => 'Reviewed accessibility information.',
            'is_published' => true,
        ]);

        $this->get('/')->assertOk()
            ->assertSee('href="'.route('pages.show', 'accessibility').'"', false)
            ->assertSee('Accessibility statement');
    }

    public function test_mobile_navigation_exposes_all_keyboard_links_without_horizontal_scrolling(): void
    {
        $response = $this->get(route('search'));

        $response->assertOk()
            ->assertSee('name="viewport" content="width=device-width, initial-scale=1"', false)
            ->assertSee('aria-label="Main navigation"', false)
            ->assertSee('grid-cols-2', false)
            ->assertSee('min-h-11', false)
            ->assertDontSee('overflow-x-auto', false);

        $html = $response->getContent();
        preg_match('/<nav aria-label="Main navigation"[^>]*>(.*?)<\\/nav>/s', $html, $matches);
        $this->assertCount(2, $matches, 'Expected the public navigation landmark.');
        $nav = $matches[1];

        foreach (['offers.index', 'brands.index', 'search', 'articles.index'] as $route) {
            $this->assertStringContainsString('href="'.route($route).'"', $nav);
        }

        $this->assertSame(4, substr_count($nav, 'min-h-11'));
        $this->assertSame(1, substr_count($nav, 'aria-current="page"'));
    }

    public function test_public_navigation_marks_only_the_current_destination(): void
    {
        $destinations = [
            'home' => null,
            'offers.index' => 'All offers',
            'brands.index' => 'Brands',
            'search' => 'Search',
            'articles.index' => 'Guides',
        ];

        foreach ($destinations as $route => $activeLabel) {
            $response = $this->get(route($route));

            $response->assertOk();
            $response->assertSee('href="#main"', false);
            $response->assertSee('id="main"', false);

            $html = $response->getContent();
            preg_match_all('/<a\\b[^>]*\\baria-current="page"[^>]*>(.*?)<\\/a>/s', $html, $matches);

            if ($activeLabel === null) {
                $this->assertCount(0, $matches[1], 'Homepage must not mark a different menu item current.');

                continue;
            }

            $this->assertCount(1, $matches[1], "Exactly one current-page link expected on {$route}.");
            $this->assertSame($activeLabel, trim(strip_tags($matches[1][0])));
        }
    }
}
