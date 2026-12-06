<?php

namespace Tests\Feature;

use App\Filament\Resources\Brands\Pages\ManageBrands;
use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Models\Brand;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogMetadataTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_metadata_overrides_do_not_change_visible_headings_or_indexing_rules(): void
    {
        foreach ([
            [Brand::class, 'brands'],
            [Category::class, 'categories'],
        ] as [$model, $route]) {
            $record = $model::create([
                'name' => 'Visible catalog name',
                'slug' => 'catalog-test',
                'description' => 'Visible catalog description',
                'seo_title' => 'Custom search title',
                'seo_description' => 'Custom search description',
                'is_published' => true,
            ]);

            $url = '/'.$route.'/'.$record->slug;
            $this->get($url)->assertOk()
                ->assertSee('<title>Custom search title · '.config('app.name').'</title>', false)
                ->assertSee('<meta name="description" content="Custom search description">', false)
                ->assertSee('Visible catalog name')
                ->assertSee('Visible catalog description');
            $this->get($url.'?page=2')->assertOk()->assertSee('content="noindex,follow"', false);

            $record->update(['seo_title' => null, 'seo_description' => null]);
            $this->get($url)->assertOk()
                ->assertSee('<title>Visible catalog name · '.config('app.name').'</title>', false)
                ->assertSee('<meta name="description" content="Visible catalog description">', false);

            $record->update(['is_published' => false]);
            $this->get($url)->assertNotFound();
        }
    }

    public function test_admin_can_save_catalog_metadata_and_validation_rejects_overlong_values(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        foreach ([
            [ManageBrands::class, 'brands'],
            [ManageCategories::class, 'categories'],
        ] as [$page, $table]) {
            $data = [
                'name' => 'Catalog entry',
                'slug' => 'catalog-entry',
                'is_published' => true,
                'seo_title' => 'SEO title',
                'seo_description' => 'SEO description',
            ];

            Livewire::test($page)
                ->callAction('create', data: [...$data, 'seo_description' => str_repeat('x', 321)])
                ->assertHasFormErrors(['seo_description']);

            Livewire::test($page)
                ->callAction('create', data: $data)
                ->assertHasNoFormErrors();

            $this->assertDatabaseHas($table, [
                'slug' => 'catalog-entry',
                'seo_title' => 'SEO title',
                'seo_description' => 'SEO description',
            ]);
        }
    }

    public function test_sitemap_uses_record_modification_time_and_omits_unpublished_records(): void
    {
        $brand = Brand::create(['name' => 'Visible', 'slug' => 'visible', 'is_published' => true]);
        $brand->forceFill(['updated_at' => now()->subDays(5)->startOfSecond()])->save();
        Brand::create(['name' => 'Hidden', 'slug' => 'hidden', 'is_published' => false]);

        $this->get('/sitemap.xml')->assertOk()
            ->assertSee('<loc>'.route('brands.show', 'visible').'</loc>', false)
            ->assertSee('<lastmod>'.$brand->fresh()->updated_at->toAtomString().'</lastmod>', false)
            ->assertDontSee('/brands/hidden');
    }
}
