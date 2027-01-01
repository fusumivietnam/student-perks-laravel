<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use App\Support\EditorialArticleDrafts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EditorialArticleDraftsTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_operations_preserve_privacy_and_escape_plain_text(): void
    {
        $drafts = new EditorialArticleDrafts;
        $article = $drafts->create($this->input() + ['slug' => 'editorial-pilot']);
        $this->assertFalse($article->is_published);
        $this->assertNull($article->published_at);

        $updated = $drafts->update($article->id, $drafts->revision($article), array_replace($this->input(), [
            'body' => '<script>alert(1)</script>',
        ]));

        $this->assertSame('editorial-pilot', $updated->slug);
        $this->get('/articles/editorial-pilot')->assertNotFound();
        $this->get('/articles')->assertDontSee('Editorial pilot');
        $this->get('/sitemap.xml')->assertDontSee('/articles/editorial-pilot');
        $this->get(route('articles.preview', $updated))->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->get(route('articles.preview', $updated))->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('articles.preview', $updated))->assertOk()
            ->assertSee('<script>alert(1)</script>')
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_create_rejects_publication_fields_and_duplicate_or_reserved_slugs(): void
    {
        $drafts = new EditorialArticleDrafts;
        $drafts->create($this->input() + ['slug' => 'editorial-pilot']);
        $historic = Article::create($this->input() + ['slug' => 'old-guide', 'is_published' => true]);
        $historic->update(['slug' => 'new-guide']);

        foreach ([
            ['slug' => 'another-draft', 'is_published' => true],
            ['slug' => 'another-draft', 'published_at' => now()],
            ['slug' => 'another-draft', 'cover_path' => 'arbitrary.png'],
            ['slug' => 'editorial-pilot'],
            ['slug' => 'old-guide'],
            ['slug' => 'Invalid slug'],
        ] as $invalid) {
            try {
                $drafts->create($this->input() + $invalid);
                $this->fail('Expected invalid draft to be rejected.');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }

        $this->assertDatabaseCount('articles', 2);
    }

    public function test_updates_reject_stale_content_and_immutable_fields(): void
    {
        $drafts = new EditorialArticleDrafts;
        $article = $drafts->create($this->input() + ['slug' => 'editorial-pilot']);
        $revision = $drafts->revision($article);
        $article->update(['body' => 'Human edit']);

        foreach ([
            [$revision, $this->input()],
            [$drafts->revision($article->fresh()), $this->input() + ['slug' => 'changed']],
            [$drafts->revision($article->fresh()), $this->input() + ['is_published' => true]],
        ] as [$expected, $input]) {
            try {
                $drafts->update($article->id, $expected, $input);
                $this->fail('Expected update to be rejected.');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }

        $this->assertSame('Human edit', $article->fresh()->body);
        $this->assertFalse($article->fresh()->is_published);
    }

    public function test_updates_reject_live_scheduled_and_historically_published_articles(): void
    {
        $drafts = new EditorialArticleDrafts;
        $live = Article::create($this->input() + ['slug' => 'live-guide', 'is_published' => true]);
        $scheduled = Article::create($this->input() + ['slug' => 'scheduled-guide', 'published_at' => now()->addDay()]);
        $historic = Article::create($this->input() + ['slug' => 'old-guide', 'is_published' => true]);
        $historic->update(['is_published' => false]);
        $renamed = Article::create($this->input() + ['slug' => 'old-renamed-guide', 'is_published' => true]);
        $renamed->update(['is_published' => false]);
        $renamed->update(['slug' => 'renamed-guide']);

        foreach ([$live, $scheduled, $historic, $renamed] as $record) {
            $record = $record->fresh();

            try {
                $drafts->update($record->id, $drafts->revision($record), array_replace($this->input(), ['body' => 'Agent edit']));
                $this->fail('Expected protected article to be rejected.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('article', $e->errors());
            }

            $this->assertSame('Draft body', $record->fresh()->body);
        }
    }

    private function input(): array
    {
        return ['title' => 'Editorial pilot', 'summary' => 'Draft summary', 'body' => 'Draft body'];
    }
}
