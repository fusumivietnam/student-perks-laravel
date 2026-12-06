<?php

namespace App\Support;

use App\Models\Article;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Offer;
use App\Models\Page;

final class LaunchReadiness
{
    public function inspect(): array
    {
        $blockers = 0;
        $warnings = 0;
        $messages = [];

        foreach (array_keys(config('launch-pages', [])) as $slug) {
            $page = Page::published()->where('slug', $slug)->first(['slug', 'body']);

            if (! $page) {
                $draftExists = Page::where('slug', $slug)->exists();
                $messages[] = ['level' => 'error', 'text' => "[BLOCK] Published legal/information page missing: /pages/{$slug}"];
                $messages[] = ['level' => 'line', 'text' => $draftExists
                    ? '       Action: review the existing draft in Filament → Pages, then publish when approved.'
                    : "       Action: create /pages/{$slug} in Filament → Pages, review its content, then publish."];
                $blockers++;
            } elseif (trim((string) $page->body) === '') {
                $messages[] = ['level' => 'error', 'text' => "[BLOCK] Published legal/information page has no content: /pages/{$slug}"];
                $blockers++;
            } elseif (preg_match('/\\[[A-Z][A-Z0-9 ,:;\\/\\-]*\\]|DRAFT FOR REVIEW/i', (string) $page->body) === 1) {
                $messages[] = ['level' => 'error', 'text' => "[BLOCK] Published legal/information page contains draft markers: /pages/{$slug}"];
                $messages[] = ['level' => 'line', 'text' => '       Action: replace unresolved template fields and review the page in Filament before launch.'];
                $blockers++;
            }
        }

        // Legacy/seeded records may predate the route-safe Filament slug validation.
        foreach ([
            'brands' => Brand::where('is_published', true),
            'categories' => Category::where('is_published', true),
            'offers' => Offer::current(),
            'articles' => Article::published(),
            'pages' => Page::published(),
        ] as $type => $query) {
            $invalidSlugs = $query->pluck('slug')->filter(
                fn ($slug): bool => ! is_string($slug)
                    || preg_match('/\\A[a-z0-9]+(?:-[a-z0-9]+)*\\z/D', $slug) !== 1
            )->count();

            if ($invalidSlugs > 0) {
                $messages[] = ['level' => 'error', 'text' => "[BLOCK] {$invalidSlugs} published {$type} have invalid public URL slugs"];
                $blockers++;
            }
        }

        $liveOffers = Offer::current()->count();

        if ($liveOffers === 0) {
            $messages[] = ['level' => 'error', 'text' => '[BLOCK] No currently visible offers'];
            $blockers++;
        } else {
            $messages[] = ['level' => 'info', 'text' => "[OK] {$liveOffers} publicly visible offers"];
        }

        $missingOfferCopy = Offer::current()->get(['title', 'summary', 'description'])->filter(
            fn (Offer $offer): bool => trim((string) $offer->title) === ''
                || trim((string) $offer->summary) === ''
                || trim((string) $offer->description) === ''
        )->count();
        if ($missingOfferCopy > 0) {
            $messages[] = ['level' => 'error', 'text' => "[BLOCK] {$missingOfferCopy} visible offers have empty title, summary or description"];
            $blockers++;
        }

        $incomplete = Offer::current()->needsEditorialReview()->count();
        if ($incomplete > 0) {
            $messages[] = ['level' => 'error', 'text' => "[BLOCK] {$incomplete} visible offers lack eligibility or redemption steps"];
            $blockers++;
        }

        $unreviewed = Offer::partnerReviewDue()->count();
        if ($unreviewed > 0) {
            $messages[] = ['level' => 'error', 'text' => "[BLOCK] {$unreviewed} visible partner links need manual review (never reviewed or older than 90 days)"];
            foreach (Offer::partnerReviewDue()->with('brand')->orderBy('id')->get() as $offer) {
                $messages[] = ['level' => 'line', 'text' => sprintf(
                    '       Offer #%d | %s | %s | %s',
                    $offer->id,
                    $offer->brand?->name ?? 'Unknown brand',
                    $offer->title,
                    route('offers.show', $offer->slug),
                )];
            }
            $messages[] = ['level' => 'line', 'text' => '       Action: open each official partner URL, verify current terms, then use "Mark link reviewed" in Filament → Offers. Never confirm unverified links.'];
            $blockers++;
        }

        $invalidLinks = Offer::current()->get(['id', 'partner_url'])->filter(
            fn (Offer $offer): bool => ! filter_var($offer->partner_url, FILTER_VALIDATE_URL)
                || parse_url($offer->partner_url, PHP_URL_SCHEME) !== 'https'
        )->count();
        if ($invalidLinks > 0) {
            $messages[] = ['level' => 'error', 'text' => "[BLOCK] {$invalidLinks} visible offers have invalid/non-HTTPS partner destinations"];
            $blockers++;
        }

        if (Article::published()->count() === 0) {
            $messages[] = ['level' => 'warn', 'text' => '[WARN] No published guides yet (optional for initial launch)'];
            $warnings++;
        }

        return ['blockers' => $blockers, 'warnings' => $warnings, 'messages' => $messages];
    }
}
