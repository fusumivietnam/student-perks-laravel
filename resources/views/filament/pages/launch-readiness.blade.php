<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Content gate</x-slot>
        <x-slot name="description">Read-only checks of published content. Passing does not authorize production launch.</x-slot>
        <div class="flex flex-wrap gap-3">
            <x-filament::badge :color="$report['blockers'] > 0 ? 'danger' : 'success'">
                {{ $report['blockers'] }} blocker groups
            </x-filament::badge>
            <x-filament::badge color="warning">{{ $report['warnings'] }} warnings</x-filament::badge>
            <x-filament::button color="gray" wire:click="$refresh">Refresh checks</x-filament::button>
        </div>
        <p class="mt-4 text-sm">{{ $report['blockers'] > 0 ? 'CONTENT GATE FAILED' : 'CONTENT GATE PASSED' }}</p>
        <ul class="mt-4 space-y-2 text-sm" aria-label="Content audit results">
            @foreach($report['messages'] as $message)
                <li class="break-words">{{ trim($message['text']) }}</li>
            @endforeach
        </ul>
    </x-filament::section>
    <x-filament::section>
        <x-slot name="heading">Editorial actions</x-slot>
        <p class="text-sm">Review and approve real content before publishing. Never mark an unverified partner link reviewed.</p>
        <div class="mt-4 flex flex-wrap gap-3">
            <x-filament::button tag="a" :href="\App\Filament\Resources\Pages\PageResource::getUrl('index')">Manage pages</x-filament::button>
            <x-filament::button tag="a" :href="\App\Filament\Resources\Offers\OfferResource::getUrl('index')">Manage offers</x-filament::button>
            <x-filament::button tag="a" color="gray" :href="\App\Filament\Pages\SiteSettings::getUrl()">Site settings</x-filament::button>
        </div>
    </x-filament::section>
    <x-filament::section>
        <x-slot name="heading">Separate launch acceptance</x-slot>
        <p class="text-sm">Browser/mobile/keyboard, real media uploads, HTTPS/TLS, backups and restore rehearsal require separate verification and owner approval. This page never publishes records, changes indexing or verifies external destinations.</p>
    </x-filament::section>
</x-filament-panels::page>
