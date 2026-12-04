<?php

namespace Tests\Feature;

use App\Filament\Pages\SiteSettings;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_defaults_do_not_require_a_saved_record(): void
    {
        $this->get('/')->assertOk()->assertSee(config('site.hero_title'));
        $this->assertDatabaseCount('site_settings', 0);
    }

    public function test_saved_settings_are_rendered_as_escaped_text(): void
    {
        SiteSetting::updateOrCreate(['id' => 1], [
            ...SiteSetting::defaults(),
            'site_name' => 'Campus Directory',
            'hero_title' => '<script>alert(1)</script>',
        ]);

        $this->get('/')->assertOk()
            ->assertSee('Campus Directory')
            ->assertSee('<script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_regular_user_cannot_access_settings(): void
    {
        $this->actingAs(User::factory()->create());

        $this->assertFalse(SiteSettings::canAccess());
        $this->get('/admin/site-settings')->assertForbidden();
    }

    public function test_admin_can_save_validated_settings(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($admin);

        Livewire::test(SiteSettings::class)
            ->set('data.site_name', '')
            ->call('save')
            ->assertHasErrors(['data.site_name' => 'required'])
            ->set('data.site_name', 'Campus Directory')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('site_settings', ['id' => 1, 'site_name' => 'Campus Directory']);
    }
}
