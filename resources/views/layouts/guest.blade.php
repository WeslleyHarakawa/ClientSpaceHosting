<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ \App\Support\Brand::title(__('ClientSpace - Premium Hosting')) }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>body{font-family:'Inter',sans-serif;}</style>
        @include('partials.theme-head')
</head>
    <body class="cs-light-native font-sans text-gray-900 antialiased">
    @includeIf('local.top')
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100">
            <div class="mb-4" style="margin-top:auto;padding-top:40px">
                <a href="/" class="flex flex-col items-center">
                    @include('partials.logo', ['width' => 220])
                </a>
            </div>
            <div class="w-full sm:max-w-md mt-2 px-6 py-6 bg-white shadow-md overflow-hidden sm:rounded-lg">
                {{ $slot }}
            </div>
            <div style="margin-top:auto;width:100%;padding-top:32px">@include('partials.credits')</div>
        </div>

        @include('partials.language', ['class' => 'cs-toggle-float'])
        @include('partials.theme-toggle', ['class' => 'cs-toggle-float'])
        @includeIf('local.bottom')
    @include('partials.forms-kit')
</body>
</html>
