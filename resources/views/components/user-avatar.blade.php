@props([
    'user' => null,
    'size' => 'w-9 h-9',
    'rounded' => 'rounded-full',
    'textSize' => 'text-xs',
    'fallbackName' => null,
    'gradient' => 'from-fuchsia-600 to-indigo-600',
    'border' => 'border border-slate-700/80',
])

@php
    $label = $user?->shown_name ?? ($fallbackName ?: 'K');
    $initial = strtoupper(mb_substr((string) $label, 0, 1));
    $avatarUrl = $user?->avatar_url;
@endphp

@if($avatarUrl)
    <img src="{{ $avatarUrl }}" alt="{{ $label }}" {{ $attributes->merge(['class' => "{$size} {$rounded} object-cover shrink-0 {$border}"]) }}>
@else
    <div {{ $attributes->merge(['class' => "{$size} {$rounded} bg-gradient-to-tr {$gradient} text-white font-bold {$textSize} flex items-center justify-center uppercase shrink-0"]) }}>
        {{ $initial }}
    </div>
@endif
