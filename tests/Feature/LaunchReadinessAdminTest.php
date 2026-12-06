<?php

namespace Tests\Feature;

use App\Filament\Pages\LaunchReadiness;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Tests\TestCase;

class LaunchReadinessAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_same_read_only_content_gate_as_cli(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        Page::create(['title' => 'Privacy', 'slug' => 'privacy', 'body' => 'Draft content', 'is_published' => false]);

        $this->assertSame(1, Artisan::call('launch:check'));
        $this->assertStringContainsString('CONTENT GATE FAILED: 6 blocker groups, 1 warnings.', Artisan::output());

        Livewire::test(LaunchReadiness::class)
            ->assertSee('CONTENT GATE FAILED')
            ->assertSee('6 blocker groups')
            ->assertSee('1 warnings')
            ->assertSee('/pages/privacy')
            ->assertSee('No currently visible offers')
            ->assertSee('review the existing draft')
            ->call('$refresh')
            ->assertSee('6 blocker groups');

        $this->assertDatabaseHas('pages', ['slug' => 'privacy', 'is_published' => false]);
        $this->assertDatabaseCount('pages', 1);
        $this->assertDatabaseCount('offers', 0);
    }

    public function test_non_admin_cannot_access_launch_readiness(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->get('/admin/launch-readiness')
            ->assertForbidden();
    }
}
