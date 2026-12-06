<article class="group flex h-full min-w-0 flex-col overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm transition duration-200 motion-safe:hover:-translate-y-1 hover:border-indigo-200 hover:shadow-xl hover:shadow-indigo-950/10 focus-within:border-indigo-400 focus-within:ring-2 focus-within:ring-indigo-300">
    <div class="relative flex min-h-24 items-center justify-between gap-3 overflow-hidden sm:min-h-36 bg-gradient-to-br from-indigo-50 via-violet-50 to-sky-50 px-5 py-4 sm:px-6 sm:py-5">
        <div class="absolute -right-8 -top-12 h-40 w-40 rounded-full border-[22px] border-white/60" aria-hidden="true"></div>
        <x-brand-mark :brand="$offer->brand" class="relative h-16 w-16" text-class="text-xl" />
        @if($offer->offer_value)
            <span class="relative min-w-0 max-w-40 wrap-anywhere rounded-full bg-white px-3 py-1.5 text-right text-xs font-bold text-brand-strong shadow-sm">{{ $offer->offer_value }}</span>
        @endif
    </div>
    <div class="flex min-w-0 flex-1 flex-col p-5 sm:p-6">
        <p class="break-words text-xs font-bold uppercase tracking-wider text-indigo-600">{{ $offer->brand->name }} <span class="mx-1 text-slate-300" aria-hidden="true">·</span> {{ $offer->category->name }}</p>
        @if($offer->offer_type)
            <p class="mt-3 w-fit max-w-full break-words rounded-md bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-700">{{ \Illuminate\Support\Str::headline($offer->offer_type) }}</p>
        @endif
        <h3 class="mt-3 break-words text-xl font-bold leading-snug tracking-tight text-slate-950">
            <a class="rounded-sm outline-offset-4 hover:text-brand-primary focus-visible:outline-2 focus-visible:outline-indigo-600" href="{{ route('offers.show', $offer->slug) }}">{{ $offer->title }}</a>
        </h3>
        <p class="mt-3 line-clamp-3 flex-1 wrap-anywhere text-sm leading-relaxed text-slate-600">{{ $offer->summary }}</p>
        @if($offer->ends_at)
            <p class="mt-4 text-sm font-semibold text-slate-700">Ends <time datetime="{{ $offer->ends_at->toDateString() }}">{{ $offer->ends_at->format('j M Y') }}</time></p>
        @endif
        <div class="mt-4 border-t border-slate-100 pt-3 sm:mt-6 sm:pt-4">
            <a class="inline-flex min-h-11 items-center gap-2 rounded-md text-sm font-bold text-brand-primary outline-offset-4 group-hover:gap-3 hover:text-indigo-900 focus-visible:outline-2 focus-visible:outline-indigo-600" href="{{ route('offers.show', $offer->slug) }}">View offer details<span class="sr-only">: {{ $offer->title }}</span> <span aria-hidden="true">→</span></a>
        </div>
    </div>
</article>
