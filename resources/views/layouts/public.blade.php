@php($site = \App\Models\SiteSetting::current())
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $__env->yieldContent('description', $site->seo_description) }}">
    <meta name="robots" content="{{ ($isPreview ?? false) ? 'noindex,nofollow,noarchive' : ($__env->yieldContent('robots') === 'noindex,nofollow' ? 'noindex,nofollow' : (!$site->indexing_enabled || (request()->has('page') && request()->routeIs('offers.index', 'search', 'brands.index', 'brands.show', 'categories.show', 'articles.index')) ? 'noindex,follow' : $__env->yieldContent('robots', 'index,follow'))) }}">
    @if(request()->routeIs('home'))
        @if(filled($site->google_verification))
            <meta name="google-site-verification" content="{{ $site->google_verification }}">
        @endif
        @if(filled($site->bing_verification))
            <meta name="msvalidate.01" content="{{ $site->bing_verification }}">
        @endif
    @endif
    <link rel="canonical" href="{{ url()->current() }}">
    @if($site->brandingImageUrl('favicon_path'))
        <link rel="icon" href="{{ $site->brandingImageUrl('favicon_path') }}">
    @else
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @endif
    @if($site->brandingImageUrl('og_image_path'))
        <meta property="og:image" content="{{ url($site->brandingImageUrl('og_image_path')) }}">
    @endif
    <meta property="og:site_name" content="{{ $site->site_name }}">
    <meta property="og:type" content="{{ $__env->yieldContent('og_type', 'website') }}">
    <meta property="og:title" content="{{ $__env->yieldContent('title', $site->site_name) }}">
    <meta property="og:description" content="{{ $__env->yieldContent('description', $site->seo_description) }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <title>{{ $__env->yieldContent('title', $site->site_name) }} · {{ $site->site_name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:p-3 focus:text-brand-strong focus:shadow-lg">Skip to content</a>
    <header class="sticky top-0 z-40 border-b border-slate-200/90 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:gap-6 sm:px-6 sm:py-4">
            <a href="{{ route('home') }}" class="inline-flex min-h-11 w-fit max-w-full items-center gap-3 rounded-lg font-extrabold tracking-tight text-brand-strong focus-visible:outline-2 focus-visible:outline-brand-primary">
                <x-site-brand-mark :site="$site" />
                <span class="min-w-0 wrap-anywhere">{{ $site->site_name }}</span>
            </a>
            <nav aria-label="Main navigation" class="grid min-w-0 grid-cols-2 gap-2 text-sm font-semibold text-slate-700 sm:flex sm:flex-wrap sm:items-center sm:justify-end sm:gap-5">
                @foreach(['offers.index' => 'All offers', 'brands.index' => 'Brands', 'search' => 'Search', 'articles.index' => 'Guides'] as $destination => $label)
                    <a class="inline-flex min-h-11 min-w-0 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-3 text-center hover:border-indigo-200 hover:bg-indigo-50 hover:text-brand-primary focus-visible:outline-2 focus-visible:outline-brand-primary aria-[current=page]:border-indigo-300 aria-[current=page]:bg-indigo-50 aria-[current=page]:text-brand-strong sm:shrink-0 sm:justify-start sm:rounded-md sm:border-0 sm:bg-transparent sm:px-1 sm:text-left sm:hover:bg-transparent sm:aria-[current=page]:underline sm:aria-[current=page]:underline-offset-8" href="{{ route($destination) }}" @if(request()->routeIs($destination)) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </header>
    <main id="main" tabindex="-1" class="scroll-mt-48 sm:scroll-mt-32 mx-auto min-h-[65vh] max-w-6xl px-4 py-8 sm:px-6 sm:py-12">
        @yield('content')
    </main>
    <footer class="mt-16 border-t border-slate-200 bg-white">
        <div class="mx-auto max-w-6xl px-4 py-10 text-sm text-slate-600 sm:px-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <span class="text-base font-extrabold text-brand-strong">{{ $site->site_name }}</span>
                <nav aria-label="Information and policies" class="flex flex-wrap gap-x-6 gap-y-2">
                    @foreach(config('launch-pages', []) as $slug => $template)
                        @if($footerPages->contains($slug))
                            <a class="inline-flex min-h-11 items-center rounded-md font-semibold hover:text-brand-primary focus-visible:outline-2 focus-visible:outline-brand-primary" href="{{ route('pages.show', $slug) }}">{{ $template['label'] }}</a>
                        @endif
                    @endforeach
                </nav>
            </div>
            <p class="mt-6 max-w-3xl leading-relaxed">{{ $site->footer_description }}</p>
        </div>
        @include('partials.analytics-consent')
    </footer>
</body>
</html>
