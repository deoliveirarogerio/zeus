<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0889DC">

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="preload" href="{{ Vite::asset('resources/fonts/lato/lato-400.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ Vite::asset('resources/fonts/lato/lato-900.woff2') }}" as="font" type="font/woff2" crossorigin>

        @routes
        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        @inertiaHead
        {{-- Título padrão só quando o SSR não respondeu (evita <title> duplicado). --}}
        @if (empty($__inertiaSsrResponse))
            <title inertia>{{ config('app.name') }}</title>
        @endif
    </head>
    <body>
        @inertia
    </body>
</html>
