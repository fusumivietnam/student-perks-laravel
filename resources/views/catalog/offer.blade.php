@extends('layouts.public')

@section('title', $offer->seo_title ?: $offer->title)
@section('description', $offer->seo_description ?: $offer->summary)
@if($isPreview ?? false)
    @section('robots', 'noindex,nofollow,noarchive')
@endif

@section('content')
    @if($isPreview ?? false)
        <div role="status" class="mb-6 rounded-xl border border-amber-300 bg-amber-50 px-5 py-4 font-semibold text-amber-950">Private admin preview of saved content — this offer may not be published. Changes must be saved before they appear here.</div>
    @endif
    <nav aria-label="Breadcrumb" class="mb-8 flex flex-wrap items-center gap-2 text-sm text-slate-500">
        <a href="{{ route('offers.index') }}" class="rounded-sm font-semibold text-indigo-700 hover:underline focus-visible:outline-2 focus-visible:outline-indigo-700">All offers</a>
        <span aria-hidden="true">/</span>
        @if($isPreview ?? false)
            <span>{{ $offer->brand->name }}</span>
        @else
            <a href="{{ route('brands.show', $offer->brand->slug) }}" class="rounded-sm hover:text-indigo-700 hover:underline focus-visible:outline-2 focus-visible:outline-indigo-700">{{ $offer->brand->name }}</a>
        @endif
        <span aria-hidden="true">/</span>
        <span class="max-w-full wrap-anywhere font-medium text-slate-700" aria-current="page">{{ $offer->title }}</span>
    </nav>

    <article class="grid min-w-0 items-start gap-8 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-x-10">
        <div class="min-w-0 lg:col-start-1 lg:row-start-1">
            <header class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                <div class="relative flex min-h-36 items-center justify-between gap-3 overflow-hidden sm:min-h-44 bg-gradient-to-br from-indigo-100 via-violet-50 to-sky-100 px-5 py-6 sm:px-10 sm:py-8">
                    <div class="absolute -right-16 -top-24 h-64 w-64 rounded-full border-[32px] border-white/50" aria-hidden="true"></div>
                    <x-brand-mark :brand="$offer->brand" class="relative h-20 w-20" text-class="text-2xl" />
                    @if($offer->offer_value)
                        <span class="relative max-w-44 break-words rounded-full bg-white px-4 py-2 text-center text-sm font-extrabold text-indigo-800 shadow-sm">{{ $offer->offer_value }}</span>
                    @endif
                </div>
                <div class="px-5 py-6 sm:px-10 sm:py-10">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-2 text-sm font-bold text-indigo-700">
                        @if($isPreview ?? false)
                            <span>{{ $offer->brand->name }}</span>
                            <span class="text-slate-300" aria-hidden="true">·</span>
                            <span>{{ $offer->category->name }}</span>
                        @else
                            <a class="rounded-sm hover:underline focus-visible:outline-2 focus-visible:outline-indigo-700" href="{{ route('brands.show', $offer->brand->slug) }}">{{ $offer->brand->name }}</a>
                            <span class="text-slate-300" aria-hidden="true">·</span>
                            <a class="rounded-sm hover:underline focus-visible:outline-2 focus-visible:outline-indigo-700" href="{{ route('categories.show', $offer->category->slug) }}">{{ $offer->category->name }}</a>
                        @endif
                    </div>
                    <x-public-page-heading class="mt-4" :title="$offer->title" :description="$offer->summary" />
                    <nav aria-label="On this page" class="mt-6 flex flex-wrap items-center gap-2 text-sm">
                        <span class="w-full font-semibold text-slate-600 sm:w-auto sm:mr-1">Jump to:</span>
                        <a href="#about-offer-title" class="inline-flex min-h-11 items-center rounded-lg border border-slate-200 bg-slate-50 px-3 font-semibold text-indigo-700 hover:border-indigo-300 hover:bg-indigo-50 focus-visible:outline-2 focus-visible:outline-indigo-700">Overview</a>
                        @if(filled($offer->eligibility))
                            <a href="#offer-eligibility-title" class="inline-flex min-h-11 items-center rounded-lg border border-slate-200 bg-slate-50 px-3 font-semibold text-indigo-700 hover:border-indigo-300 hover:bg-indigo-50 focus-visible:outline-2 focus-visible:outline-indigo-700">Eligibility</a>
                        @endif
                        @if(filled($offer->redemption_steps))
                            <a href="#offer-redemption-title" class="inline-flex min-h-11 items-center rounded-lg border border-slate-200 bg-slate-50 px-3 font-semibold text-indigo-700 hover:border-indigo-300 hover:bg-indigo-50 focus-visible:outline-2 focus-visible:outline-indigo-700">How to redeem</a>
                        @endif
                        <a href="#offer-partner" class="inline-flex min-h-11 items-center rounded-lg border border-slate-200 bg-slate-50 px-3 font-semibold text-indigo-700 hover:border-indigo-300 hover:bg-indigo-50 focus-visible:outline-2 focus-visible:outline-indigo-700">Partner link status</a>
                    </nav>
                </div>
            </header>
        </div>
        <aside id="offer-partner" tabindex="-1" aria-label="Offer details and partner link" class="scroll-mt-48 sm:scroll-mt-32 min-w-0 rounded-3xl border border-indigo-100 bg-white p-6 shadow-sm lg:col-start-2 lg:row-start-1 lg:row-span-2 lg:sticky lg:top-28">
            <p class="text-xs font-extrabold uppercase tracking-[0.15em] text-indigo-600">Offer details</p>
            @if($offer->offer_value)
                <p class="mt-3 break-words text-2xl font-extrabold tracking-tight text-slate-950">{{ $offer->offer_value }}</p>
            @endif
            <dl class="mt-5 divide-y divide-slate-100 border-y border-slate-100 text-sm">
                <div class="flex items-start justify-between gap-3 py-3">
                    <dt class="text-slate-500">Brand</dt>
                    <dd class="min-w-0 wrap-anywhere text-right font-semibold text-slate-900">{{ $offer->brand->name }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3 py-3">
                    <dt class="text-slate-500">Category</dt>
                    <dd class="min-w-0 wrap-anywhere text-right font-semibold text-slate-900">{{ $offer->category->name }}</dd>
                </div>
                @if($offer->ends_at)
                    <div class="flex items-start justify-between gap-3 py-3">
                        <dt class="text-slate-500">Offer ends</dt>
                        <dd class="min-w-0 wrap-anywhere text-right font-semibold text-slate-900"><time datetime="{{ $offer->ends_at->toDateString() }}">{{ $offer->ends_at->format('j M Y') }}</time></dd>
                    </div>
                @endif
            </dl>
            @if($isPreview ?? false)
                <p class="mt-6 rounded-xl bg-amber-50 p-4 text-sm font-semibold text-amber-950">External redemption links are disabled in preview.</p>
            @elseif($offer->hasReviewedPartnerDestination())
                <a href="{{ $offer->partner_url }}" target="_blank" rel="noopener noreferrer sponsored" class="mt-6 flex min-h-12 items-center justify-center gap-2 rounded-xl bg-indigo-700 px-4 py-3 text-center text-sm font-extrabold text-white transition hover:bg-indigo-800 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-indigo-700">Visit provider website <span aria-hidden="true">↗</span></a>
            @elseif(! $offer->hasValidPartnerDestination())
                <p role="status" class="mt-6 rounded-xl bg-rose-50 p-4 text-sm font-semibold text-rose-800">Partner link is temporarily unavailable. Please check again later.</p>
            @else
                <p role="status" class="mt-6 rounded-xl bg-amber-50 p-4 text-sm font-semibold text-amber-950">Partner destination is awaiting editorial review. The link will be available after editorial review.</p>
            @endif
            <p class="mt-4 text-sm leading-relaxed text-slate-600">You'll leave {{ \App\Models\SiteSetting::current()->site_name }}. The provider determines eligibility and handles redemption. Terms and availability may change.</p>
            <a href="{{ route('offers.index') }}" class="mt-5 inline-flex min-h-11 items-center rounded-md text-sm font-bold text-indigo-700 hover:underline focus-visible:outline-2 focus-visible:outline-indigo-700">← Browse more offers</a>
        </aside>
        <div class="min-w-0 lg:col-start-1 lg:row-start-2">
            <div class="space-y-6">
                <section aria-labelledby="about-offer-title" class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8">
                    <h2 id="about-offer-title" class="scroll-mt-48 sm:scroll-mt-32 text-2xl font-extrabold tracking-tight">About this offer</h2>
                    <div class="mt-4 whitespace-pre-line break-words leading-7 text-slate-700">{{ $offer->description }}</div>
                </section>

                @if($offer->eligibility)
                    <section aria-labelledby="offer-eligibility-title" class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8">
                        <h2 id="offer-eligibility-title" class="scroll-mt-48 sm:scroll-mt-32 text-2xl font-extrabold tracking-tight">Who is eligible?</h2>
                        <p class="mt-4 whitespace-pre-line break-words leading-7 text-slate-700">{{ $offer->eligibility }}</p>
                    </section>
                @endif

                @if($offer->redemption_steps)
                    <section aria-labelledby="offer-redemption-title" class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-8">
                        <h2 id="offer-redemption-title" class="scroll-mt-48 sm:scroll-mt-32 text-2xl font-extrabold tracking-tight">How to redeem</h2>
                        <p class="mt-4 whitespace-pre-line break-words leading-7 text-slate-700">{{ $offer->redemption_steps }}</p>
                    </section>
                @endif

                <p class="text-sm text-slate-500">Last updated: <time datetime="{{ $offer->updated_at->toDateString() }}">{{ $offer->updated_at->format('j M Y') }}</time>@if($offer->ends_at) · Valid until <time datetime="{{ $offer->ends_at->toDateString() }}">{{ $offer->ends_at->format('j M Y') }}</time>@endif</p>
            </div>
        </div>
    </article>
@endsection
