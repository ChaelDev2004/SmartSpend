@props([
    'user' => null,
    'size' => 34,
    'rounded' => '10px',
    'fontSize' => null,
])

@php
    $user = $user ?? auth()->user();
    $url = $user?->avatar_url;
    $initials = $user?->initials ?? 'U';
    $dim = is_numeric($size) ? $size . 'px' : $size;
    $fs = $fontSize ?? (is_numeric($size) ? max(10, (int) round($size * 0.38)) . 'px' : '0.8rem');
@endphp

<div {{ $attributes->merge(['class' => 'x-user-avatar']) }}
     style="width:{{ $dim }};height:{{ $dim }};border-radius:{{ $rounded }};overflow:hidden;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;background:linear-gradient(135deg,#16a34a,#22c55e);color:#fff;font-weight:700;font-size:{{ $fs }};line-height:1;">
    @if($url)
        <img src="{{ $url }}" alt="{{ $user->name ?? 'User' }}" style="width:100%;height:100%;object-fit:cover;display:block;">
    @else
        <span aria-hidden="true">{{ $initials }}</span>
    @endif
</div>
