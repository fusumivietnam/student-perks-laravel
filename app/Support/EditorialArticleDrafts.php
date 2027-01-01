<?php

namespace App\Support;

use App\Models\Article;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Internal draft operations. The transport must authenticate and authorize every call.
 */
class EditorialArticleDrafts
{
    public function create(array $input): Article
    {
        $data = $this->validate($input, true);

        return DB::transaction(fn (): Article => Article::create($data + [
            'is_published' => false,
            'published_at' => null,
        ])->refresh());
    }

    public function update(int $id, string $revision, array $input): Article
    {
        $data = $this->validate($input, false);

        return DB::transaction(function () use ($id, $revision, $data): Article {
            $article = Article::query()->lockForUpdate()->findOrFail($id);

            if ($article->is_published || $article->published_at !== null || $article->slug_was_published
                || DB::table('article_slug_redirects')->where('article_id', $id)->exists()) {
                throw ValidationException::withMessages(['article' => 'Only never-published, unscheduled drafts may be edited.']);
            }

            if (! hash_equals($this->revision($article), $revision)) {
                throw ValidationException::withMessages(['revision' => 'The article changed. Reload before editing.']);
            }

            $article->fill($data)->save();

            return $article->refresh();
        });
    }

    public function revision(Article $article): string
    {
        $attributes = $article->getAttributes();
        ksort($attributes);

        return hash('sha256', json_encode($attributes, JSON_THROW_ON_ERROR));
    }

    private function validate(array $input, bool $creating): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['required', 'string', 'max:4000'],
            'body' => ['required', 'string', 'max:50000'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:1000'],
        ];

        if ($creating) {
            $rules['slug'] = ['required', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:articles,slug', 'unique:article_slug_redirects,slug'];
        }

        if (array_diff_key($input, $rules) !== []) {
            throw ValidationException::withMessages(['input' => 'Unsupported article fields.']);
        }

        return Validator::make($input, $rules)->validate();
    }
}
