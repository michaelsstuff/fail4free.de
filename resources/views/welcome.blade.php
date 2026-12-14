<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        <title>{{ config('app.name') }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-gray-50 text-gray-900 antialiased">
        <div class="flex min-h-screen flex-col items-center justify-center px-6">
            <x-application-logo class="h-16 w-16 text-gray-800" />

            <h1 class="mt-6 text-xl font-semibold tracking-tight">{{ config('app.name') }}</h1>

            @auth
                <a href="{{ route('start') }}"
                    class="mt-8 inline-block rounded-md bg-gray-800 px-5 py-2 text-sm font-medium text-white hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">
                    {{ __('Zum Startbereich') }}
                </a>
            @else
                <a href="{{ route('login') }}"
                    class="mt-8 inline-block rounded-md bg-gray-800 px-5 py-2 text-sm font-medium text-white hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">
                    {{ __('Anmelden') }}
                </a>
            @endauth

            <p class="mt-4 text-sm text-gray-500">{{ __('Zugang nur per Einladung.') }}</p>
        </div>
    </body>
</html>
