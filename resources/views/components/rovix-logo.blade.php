@props([
    'class' => 'w-9 h-9',
    'variant' => 'light',
])

@php
    $bodyFill = $variant === 'dark' ? '#FFFFFF' : '#1E3A8A';
    $accentFill = '#F59E0B';
@endphp

<svg {{ $attributes->merge(['class' => $class . ' shrink-0 select-none !shadow-none']) }} viewBox="242 252 541 520" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <!-- Aksen Safety Amber pada Lengkungan Dalam Huruf R -->
    <path
        d="M 513.5 475 L 544 475 A 37 37 0 0 1 544 549 L 513.5 549 A 37 37 0 0 0 513.5 475 Z"
        fill="{{ $accentFill }}"
    />

    <!-- Bodi Monogram Geometris Bulat Terbuka RO -->
    <path
        d="M 334.6 401 A 237 237 0 1 1 706.3 684.7 L 655.2 625.6 A 159 159 0 1 0 430.2 401 L 544 401 A 111 111 0 0 1 599.5 608.1 L 712.1 738 L 615.4 738 A 237 237 0 0 1 307.2 503 L 385.2 503 A 159 159 0 0 0 554.5 670.7 L 449.0 549 L 544 549 A 37 37 0 0 0 544 475 L 308 475 L 244 401 Z"
        fill="{{ $bodyFill }}"
    />
</svg>
