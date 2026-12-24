@props(['name'])

{{-- Ikon panel internal dari Design System di Figma (garis 2px pada kotak 24px). Hiasan; teksnya ada di elemen pemakainya. --}}
@php
    $paths = [
        'home' => '<path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9Z"/>',
        'clipboard' => '<path d="M9 3.5h6v3H9v-3Z"/><path d="M7 5H5v16h14V5h-2"/><path d="m8.5 13 2.5 2.5 4.5-5"/>',
        'coffee' => '<path d="M4 9h13v6a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V9Z"/><path d="M17 11h1.5a2.5 2.5 0 0 1 0 5H17"/><path d="M8 3.5V6M12 3.5V6"/>',
        'tag' => '<path d="M3 4.5v6.7a2 2 0 0 0 .6 1.4l7.8 7.8a2 2 0 0 0 2.8 0l6.2-6.2a2 2 0 0 0 0-2.8l-7.8-7.8A2 2 0 0 0 11.2 3H4.5A1.5 1.5 0 0 0 3 4.5Z"/><path d="M7.75 7.75h.01"/>',
        'box' => '<path d="m3 7.5 9-4 9 4v9l-9 4-9-4v-9Z"/><path d="m3 7.5 9 4 9-4M12 11.5v9"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M3 20c0-3.5 2.7-6 6-6s6 2.5 6 6"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.3c1.8.8 3 2.9 3 5.7"/>',
        'bell' => '<path d="M6 16v-5a6 6 0 0 1 12 0v5l2 2H4l2-2Z"/><path d="M10 21h4"/>',
        'logout' => '<path d="M10 4H5v16h5"/><path d="m15 8 4 4-4 4M19 12H9"/>',
    ];
@endphp

<svg {{ $attributes->class('panel-icon') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$name] !!}</svg>
