@props([
    'variant' => 'dark', // 'dark' = for dark navy backgrounds, 'light' = for white/light backgrounds
    'size' => 'md',      // 'sm', 'md', 'lg'
    'showTagline' => true,
    'compact' => false,  // true = icon mark only (for collapsed sidebar)
])

@php
    $wordSize = match($size) {
        'sm' => 'crew-wordmark-sm',
        'lg' => 'crew-wordmark-lg',
        default => 'crew-wordmark-md',
    };
    $taglineSize = match($size) {
        'sm' => 'crew-tagline-sm',
        'lg' => 'crew-tagline-lg',
        default => 'crew-tagline-md',
    };
    $logoType = $variant === 'light' ? 'light' : 'dark';
    $hasCustom = \App\Models\Setting::hasCustomLogo($logoType);
@endphp

@if($compact)
    @if(\App\Models\Setting::hasCustomIcon())
        <img src="{{ app_icon() }}" alt="{{ app_setting('company_name', 'Crew') }}" class="w-8 h-8 rounded-xl object-contain shrink-0">
    @else
        <img src="{{ asset('crew-icon.svg') }}" alt="Crew" class="w-8 h-8 rounded-xl object-contain shrink-0">
    @endif
@elseif($hasCustom)
    <img src="{{ app_logo($logoType) }}"
         alt="{{ app_setting('company_name', 'Crew') }} Logo"
         {{ $attributes->merge(['class' => ($size === 'lg' ? 'h-11' : 'h-9') . ' w-auto max-w-[190px] object-contain shrink-0']) }}>
@else
    <div {{ $attributes->merge(['class' => 'inline-flex flex-col leading-none select-none']) }}>
        <span class="crew-wordmark {{ $wordSize }}">crew</span>
        @if($showTagline)
            <span class="crew-tagline {{ $taglineSize }} {{ $variant === 'light' ? 'crew-tagline-light' : 'crew-tagline-dark' }}">
                <span class="crew-tagline-lead">People,</span> <span class="crew-tagline-accent">connected.</span>
            </span>
        @endif
    </div>
@endif
