<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0B2A66">
        <link rel="icon" type="image/svg+xml" href="/images/logo-sac.svg">
        <link rel="alternate icon" href="/favicon.ico">
        <title inertia>{{ config('app.name', 'DEAL TO DEAL') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
