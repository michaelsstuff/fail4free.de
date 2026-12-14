<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        <title>{{ config('app.name') }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        <x-theme-init />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-gray-50 dark:bg-slate-950 text-gray-900 dark:text-slate-100 antialiased">
        <div class="relative flex min-h-screen flex-col items-center justify-center px-6">
            <div class="absolute top-4 right-4">
                <x-theme-toggle />
            </div>

            <x-application-logo class="h-16 w-16 text-gray-800 dark:text-slate-100" />

            <h1 class="mt-6 text-xl font-semibold tracking-tight">{{ config('app.name') }}</h1>

            @auth
                <a href="{{ route('start') }}"
                    class="mt-8 inline-block rounded-md bg-gray-800 dark:bg-indigo-600 px-5 py-2 text-sm font-medium text-white hover:bg-gray-700 dark:hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500 dark:focus:ring-indigo-500 dark:focus:ring-offset-slate-950">
                    {{ __('Zum Startbereich') }}
                </a>
            @else
                <a href="{{ route('login') }}"
                    class="mt-8 inline-block rounded-md bg-gray-800 dark:bg-indigo-600 px-5 py-2 text-sm font-medium text-white hover:bg-gray-700 dark:hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500 dark:focus:ring-indigo-500 dark:focus:ring-offset-slate-950">
                    {{ __('Anmelden') }}
                </a>
            @endauth

            <p class="mt-4 text-sm text-gray-500 dark:text-slate-400">{{ __('Zugang nur per Einladung.') }}</p>
        </div>
    </body>
</html>
