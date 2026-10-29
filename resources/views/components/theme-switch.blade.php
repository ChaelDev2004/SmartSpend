@props([
    'id' => null,
])

@php
    $inputId = $id ?: 'themeToggle-' . uniqid();
@endphp

{{-- From Uiverse.io by alexruix — checked = light (sun), unchecked = dark (moon) --}}
<label {{ $attributes->class(['switch', 'theme-switch']) }} title="Toggle dark mode">
    <input
        type="checkbox"
        id="{{ $inputId }}"
        class="js-theme-switch"
        aria-label="Toggle light and dark mode"
    >
    <span class="slider" aria-hidden="true"></span>
</label>
