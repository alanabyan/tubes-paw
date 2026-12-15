@props(['title' => null, 'site' => false])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    {{-- Halaman publik memakai body.site (resources/css/site.css); panel tetap memakai gaya Tailwind. --}}
    <body {{ $attributes->class($site ? 'site' : 'min-h-screen bg-kopi-50 font-sans text-stone-800 antialiased') }}>
        {{ $slot }}
    </body>
</html>
