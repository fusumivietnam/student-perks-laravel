<?php

namespace Tests\Feature;

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Article;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Offer;
use App\Models\Page;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditorialSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_homepage_describes_an_independent_directory_without_claiming_official_partnership(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Discover student benefits, education offers and useful resources from independent providers.')
            ->assertSee('<meta property="og:site_name" content="Student Access Hub">', false)
            ->assertSee('<link rel="icon" type="image/svg+xml" href="'.asset('favicon.svg').'">', false)
            ->assertSee('<title>Student deals and education benefits · Student Access Hub</title>', false)
            ->assertDontSee('Student Perks Hub')
            ->assertSee('Student Access Hub is an independent information directory.')
            ->assertDontSee('from official partners');
    }

    public function test_catalog_and_reviewed_offer_copy_does_not_imply_official_partnership(): void
    {
        $brand = Brand::create(['name' => 'Provider', 'slug' => 'provider', 'is_published' => true]);
        $category = Category::create(['name' => 'Software', 'slug' => 'software', 'is_published' => true]);
        $offer = Offer::create([
            'brand_id' => $brand->id, 'category_id' => $category->id, 'title' => 'Education offer',
            'slug' => 'education-offer', 'summary' => 'Summary', 'description' => 'Details',
            'partner_url' => 'https://example.org/redeem', 'is_published' => true,
        ]);
        $offer->forceFill(['partner_reviewed_at' => now()])->save();

        $this->get('/offers')->assertOk()->assertDontSee('official partner offers');
        $this->get('/offers/education-offer')->assertOk()
            ->assertSee('Visit provider website')
            ->assertSee('href="https://example.org/redeem"', false)
            ->assertDontSee('Visit official partner');
    }

    public function test_articles_and_pages_are_public_only_when_published(): void
    {
        Article::create([
            'title' => 'Student guide', 'slug' => 'student-guide', 'summary' => 'Learn about discounts',
            'body' => '<script>alert(1)</script> Safe guidance', 'is_published' => true,
            'seo_title' => '\"><script>evil()</script>',
        ]);
        Article::create([
            'title' => 'Embargoed', 'slug' => 'embargoed', 'summary' => 'Later',
            'body' => 'Not public', 'is_published' => true, 'published_at' => now()->addDay(),
        ]);
        Article::create([
            'title' => 'Draft', 'slug' => 'draft', 'summary' => 'Not ready',
            'body' => 'Not public', 'is_published' => false,
        ]);
        Page::create(['title' => 'About', 'slug' => 'about', 'body' => 'Our mission', 'is_published' => true]);
        Page::create(['title' => 'Internal', 'slug' => 'internal', 'body' => 'Private', 'is_published' => false]);

        $this->get('/articles')->assertOk()->assertSee('Student guide')->assertDontSee('Embargoed')->assertDontSee('Draft');
        $this->get('/articles/student-guide')->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('evil()', false)
            ->assertDontSee('<script>evil()</script>', false);
        $this->get('/articles/embargoed')->assertNotFound();
        $this->get('/articles/draft')->assertNotFound();
        $this->get('/pages/about')->assertOk()->assertSee('Our mission');
        $this->get('/pages/internal')->assertNotFound();
    }

    public function test_sitemap_only_includes_visible_content_and_never_drafts_or_expired_offers(): void
    {
        $brand = Brand::create(['name' => 'Acme', 'slug' => 'acme', 'is_published' => true]);
        $category = Category::create(['name' => 'Software', 'slug' => 'software', 'is_published' => true]);
        foreach ([
            ['slug' => 'active', 'is_published' => true],
            ['slug' => 'draft', 'is_published' => false],
            ['slug' => 'expired', 'is_published' => true, 'ends_at' => now()->subDay()],
        ] as $data) {
            Offer::create(array_merge([
                'brand_id' => $brand->id, 'category_id' => $category->id,
                'title' => 'Offer', 'summary' => 'Summary', 'description' => 'Terms',
                'partner_url' => 'https://example.org/redeem',
            ], $data));
        }
        Article::create([
            'title' => 'Guide', 'slug' => 'guide', 'summary' => 'Summary',
            'body' => 'Body', 'is_published' => true,
        ]);
        Page::create(['title' => 'Terms', 'slug' => 'terms', 'body' => 'Terms', 'is_published' => true]);
        Page::create(['title' => 'Draft', 'slug' => 'draft', 'body' => 'Hidden', 'is_published' => false]);

        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('/offers/active')->assertDontSee('/offers/draft')->assertDontSee('/offers/expired')
            ->assertSee('/articles/guide')->assertSee('/pages/terms')->assertDontSee('/pages/draft');
        $this->get('/search?q=Acme')->assertOk()->assertSee('noindex,follow');
        $this->get(route('robots'))->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Sitemap: '.route('sitemap'), false)
            ->assertSee('Disallow: /admin', false)
            ->assertSee('Disallow: /editor/previews/', false)
            ->assertDontSee('Disallow: /search', false);
    }

    public function test_invalid_partner_link_is_not_rendered_as_clickable_url(): void
    {
        $brand = Brand::create(['name' => 'Brand', 'slug' => 'brand', 'is_published' => true]);
        $category = Category::create(['name' => 'Category', 'slug' => 'category', 'is_published' => true]);
        Offer::create([
            'brand_id' => $brand->id, 'category_id' => $category->id, 'title' => 'Offer',
            'slug' => 'unsafe', 'summary' => 'Summary', 'description' => 'Details',
            'partner_url' => 'javascript:alert(1)', 'is_published' => true,
        ]);

        $this->get('/offers/unsafe')->assertOk()
            ->assertSee('Partner link is temporarily unavailable')
            ->assertDontSee('href="javascript:', false);
    }

    public function test_editorial_admin_resources_are_registered(): void
    {
        $panel = Filament::getPanel('admin');
        $this->assertContains(ArticleResource::class, $panel->getResources());
        $this->assertContains(PageResource::class, $panel->getResources());
    }
}
