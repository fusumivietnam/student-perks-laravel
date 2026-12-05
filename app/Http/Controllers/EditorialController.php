<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Offer;
use App\Models\Page;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EditorialController extends Controller
{
    public function articles(): View
    {
        return view('editorial.articles', [
            'articles' => Article::published()
                ->select(['id', 'title', 'slug', 'summary', 'cover_path', 'published_at', 'created_at'])
                ->orderByDesc('published_at')->latest()->orderByDesc('id')->paginate(12),
        ]);
    }

    public function article(string $slug): View|RedirectResponse
    {
        $article = Article::published()->where('slug', $slug)->first();

        if ($article) {
            return view('editorial.article', ['article' => $article]);
        }

        $articleId = DB::table('article_slug_redirects')->where('slug', $slug)->value('article_id');
        abort_unless($articleId, 404);

        $currentArticle = Article::published()->findOrFail($articleId);

        return redirect()->route('articles.show', $currentArticle->slug, 301);
    }

    public function page(string $slug): View|RedirectResponse
    {
        $page = Page::published()->where('slug', $slug)->first();

        if ($page) {
            return view('editorial.page', ['page' => $page]);
        }

        $pageId = DB::table('page_slug_redirects')->where('slug', $slug)->value('page_id');
        abort_unless($pageId, 404);

        $currentPage = Page::published()->findOrFail($pageId);

        return redirect()->route('pages.show', $currentPage->slug, 301);
    }

    public function previewArticle(Request $request, Article $article): Response
    {
        abort_unless($request->user()?->is_admin, 403);

        return $this->privatePreview('editorial.article', ['article' => $article, 'isPreview' => true]);
    }

    public function previewPage(Request $request, Page $page): Response
    {
        abort_unless($request->user()?->is_admin, 403);

        return $this->privatePreview('editorial.page', ['page' => $page, 'isPreview' => true]);
    }

    private function privatePreview(string $view, array $data): Response
    {
        return response()->view($view, $data)->withHeaders([
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
            'Pragma' => 'no-cache',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    public function robots(): Response
    {
        $site = SiteSetting::current();
        $directives = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /editor/previews/',
        ];

        if ($site->block_ai_training) {
            foreach (['GPTBot', 'ClaudeBot', 'Google-Extended'] as $crawler) {
                array_push($directives, '', 'User-agent: '.$crawler, 'Disallow: /');
            }
        }

        if ($site->indexing_enabled) {
            array_push($directives, '', 'Sitemap: '.route('sitemap'));
        }

        return response(implode("\n", $directives)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        abort_unless(SiteSetting::current()->indexing_enabled, 404);

        $locations = collect([
            route('home'), route('offers.index'), route('brands.index'), route('articles.index'),
        ]);

        foreach (Brand::where('is_published', true)->pluck('slug') as $slug) {
            $locations->push(route('brands.show', $slug));
        }
        foreach (Category::where('is_published', true)->pluck('slug') as $slug) {
            $locations->push(route('categories.show', $slug));
        }
        foreach (Offer::current()->pluck('slug') as $slug) {
            $locations->push(route('offers.show', $slug));
        }
        foreach (Article::published()->pluck('slug') as $slug) {
            $locations->push(route('articles.show', $slug));
        }
        foreach (Page::published()->pluck('slug') as $slug) {
            $locations->push(route('pages.show', $slug));
        }

        return response()->view('editorial.sitemap', ['locations' => $locations], 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
