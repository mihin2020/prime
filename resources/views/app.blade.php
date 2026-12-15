<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0A325D">
        <link rel="icon" href="{{ app(\App\Core\Settings\Branding::class)->logoUrl() }}">
        <title inertia>{{ config('app.name', 'PRIME RISE ACADEMY') }}</title>
        @routes
        @vite(['resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        @isset($og)
            <meta property="og:title" content="{{ $og['title'] ?? '' }}">
            <meta property="og:description" content="{{ $og['description'] ?? '' }}">
        @endisset
        @inertiaHead
    </head>
    <body>
        @inertia
    </body>
</html>
