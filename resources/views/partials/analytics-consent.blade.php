@php
    $measurementId = config('services.ga4.measurement_id');
    $analyticsEnabled = app()->environment('production')
        && config('services.ga4.enabled') === true
        && request()->isSecure()
        && ! ($isPreview ?? false)
        && request()->routeIs('home', 'offers.index', 'offers.show', 'brands.index', 'brands.show', 'categories.show', 'search', 'articles.index', 'articles.show', 'pages.show')
        && is_string($measurementId)
        && preg_match('/\AG-[A-Z0-9]{4,20}\z/', $measurementId) === 1
        && $footerPages->contains('privacy');
@endphp
@if($analyticsEnabled)
    <div id="analytics-consent" data-measurement-id="{{ $measurementId }}" data-page-location="{{ url()->current() }}" class="mx-auto max-w-6xl px-4 pb-8 sm:px-6">
        <button type="button" data-analytics-preferences class="min-h-11 rounded-md text-sm font-semibold text-indigo-800 underline focus-visible:outline-2 focus-visible:outline-indigo-700" aria-expanded="false" aria-controls="analytics-options" hidden>Cookie preferences</button>
        <section id="analytics-options" aria-labelledby="analytics-title" class="mt-2 rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-700" hidden>
            <h2 id="analytics-title" class="text-base font-bold text-slate-900">Your privacy choices</h2>
            <p class="mt-2">With your permission, we use Google Analytics to understand website usage. You can decline or change your choice at any time. <a href="{{ route('pages.show', 'privacy') }}" class="font-semibold text-indigo-800 underline">Privacy Policy</a></p>
            <div class="mt-4 flex flex-wrap gap-3">
                <button type="button" data-analytics-reject class="min-h-11 rounded-lg border border-slate-300 px-4 font-semibold focus-visible:outline-2 focus-visible:outline-indigo-700">Reject analytics</button>
                <button type="button" data-analytics-accept class="min-h-11 rounded-lg border border-slate-300 px-4 font-semibold focus-visible:outline-2 focus-visible:outline-indigo-700">Accept analytics</button>
            </div>
        </section>
    </div>
@endif
