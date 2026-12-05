@props([
    'user' => null,
    'size' => 34,
    'rounded' => '10px',
    'fontSize' => null,
])

@php
    $user = $user ?? auth()->user();
    $url = $user?->avatar_url ?: \App\Models\User::defaultAvatarUrl();
    $dim = is_numeric($size) ? $size . 'px' : $size;
    $fs = $fontSize ?? (is_numeric($size) ? max(10, (int) round($size * 0.38)) . 'px' : '0.8rem');
@endphp

<div {{ $attributes->merge(['class' => 'x-user-avatar']) }}
     style="width:{{ $dim }};height:{{ $dim }};border-radius:{{ $rounded }};overflow:hidden;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;background:#1a1a1a;color:#fff;font-weight:700;font-size:{{ $fs }};line-height:1;">
    <img src="{{ $url }}"
         alt="{{ $user->name ?? 'User' }}"
         style="width:100%;height:100%;object-fit:cover;display:block;"
         onerror="this.onerror=null;this.src='{{ \App\Models\User::defaultAvatarUrl() }}';">
</div>
