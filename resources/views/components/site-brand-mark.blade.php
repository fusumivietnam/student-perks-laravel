@props(['site'])

@if($site->brandingImageUrl('logo_path'))
    <img src="{{ $site->brandingImageUrl('logo_path') }}" alt="" width="36" height="36" class="h-9 w-9 shrink-0 rounded-lg object-contain">
@else
    <span class="flex h-9 min-w-9 shrink-0 items-center justify-center rounded-xl bg-brand-primary px-1 text-xs font-black text-white" aria-hidden="true">{{ $site->short_name }}</span>
@endif
