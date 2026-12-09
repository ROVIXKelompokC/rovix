@props(['class' => 'w-7 h-7'])

@php
    static $rovixLogoCounter = 0;
    $rovixLogoCounter++;
    $gradId = 'rovixGrad' . $rovixLogoCounter;
    $clipId = 'rovixClip' . $rovixLogoCounter;
@endphp

<svg {{ $attributes->merge(['class' => $class . ' shrink-0 select-none']) }} viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <defs>
        <linearGradient id="{{ $gradId }}" x1="2" y1="2" x2="34" y2="34" gradientUnits="userSpaceOnUse">
            <stop offset="0%" stop-color="#22C55E"/>
            <stop offset="55%" stop-color="#16A34A"/>
            <stop offset="100%" stop-color="#15803D"/>
        </linearGradient>
        <clipPath id="{{ $clipId }}">
            <rect width="36" height="36" rx="10"/>
        </clipPath>
    </defs>

    <g clip-path="url(#{{ $clipId }})">
        <!-- Squircle Base Emerald -->
        <rect width="36" height="36" rx="10" fill="url(#{{ $gradId }})"/>

        <!-- Cahaya Sudut Atas Halus -->
        <circle cx="9" cy="7" r="14" fill="#FFFFFF" fill-opacity="0.12"/>

        <!-- Siluet Perspektif Jalan Raya (Dark Slate) -->
        <path d="M 7.5 36 C 10.5 26, 13.5 18, 15.8 13 L 20.2 13 C 22.5 18, 25.5 26, 28.5 36 Z"
            fill="#0F172A" fill-opacity="0.92"/>

        <!-- Garis Bahu Jalan Mint -->
        <path d="M 8.6 36 C 11.2 26, 13.9 18, 16 13"
            stroke="#86EFAC" stroke-width="1.2" stroke-linecap="round" stroke-opacity="0.85"/>
        <path d="M 27.4 36 C 24.8 26, 22.1 18, 20 13"
            stroke="#86EFAC" stroke-width="1.2" stroke-linecap="round" stroke-opacity="0.85"/>

        <!-- Marka Jalan Perspektif -->
        <rect x="17.25" y="15.5" width="1.5" height="3.2" rx="0.75" fill="#FFFFFF" fill-opacity="0.9"/>
        <rect x="17" y="21" width="2" height="4.5" rx="1" fill="#FFFFFF" fill-opacity="0.95"/>
        <rect x="16.75" y="28" width="2.5" height="5.5" rx="1.25" fill="#FFFFFF"/>

        <!-- Titik Beacon GIS / Vigilance di Cakrawala -->
        <circle cx="18" cy="8.5" r="4" fill="#FFFFFF" fill-opacity="0.22"/>
        <circle cx="18" cy="8.5" r="2.1" fill="#FFFFFF"/>
    </g>

    <!-- Rim Halus -->
    <rect x="0.5" y="0.5" width="35" height="35" rx="9.5" stroke="#FFFFFF" stroke-opacity="0.24"/>
</svg>
