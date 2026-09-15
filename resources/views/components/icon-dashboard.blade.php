@props([
    'class' => '',
])

@php
    $bag = $attributes ?? new \Illuminate\View\ComponentAttributeBag();
    $iconStyle = 'display:inline-block;vertical-align:-0.125em;flex-shrink:0;'.$bag->get('style', '');
@endphp

<svg {{ $bag->except('style')->merge([
        'class' => trim('icon-dashboard '.$class),
        'xmlns' => 'http://www.w3.org/2000/svg',
        'width' => '1em',
        'height' => '1em',
        'viewBox' => '0 0 24 24',
        'aria-hidden' => 'true',
        'focusable' => 'false',
    ]) }} style="{{ $iconStyle }}">
    <path d="M0 0h24v24H0z" fill="none" />
    <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2 5a2 2 0 0 1 2-2h6v18H4a2 2 0 0 1-2-2zm12-2h6a2 2 0 0 1 2 2v5h-8zm0 11h8v5a2 2 0 0 1-2 2h-6z" />
</svg>
