<!DOCTYPE html>
<html lang="de">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        <title>@yield('title') — fail4free.de</title>

        <link rel="icon" type="image/svg+xml" href="/favicon.svg">

        <x-theme-init />
        @if (file_exists(public_path('build/manifest.json')))
            @vite(['resources/css/app.css'])
        @endif
    </head>
    <body class="bg-gray-50 dark:bg-slate-950 font-sans text-gray-900 dark:text-slate-100 antialiased">
        <div class="flex min-h-screen flex-col items-center justify-center px-6 text-center">
            <a href="/" aria-label="fail4free.de">
                <x-application-logo class="h-14 w-14 text-gray-800 dark:text-slate-100" />
            </a>

            <p class="mt-6 text-xs font-semibold uppercase tracking-widest text-gray-400 dark:text-slate-500">
                Fehler @yield('code')
            </p>

            <h1 class="mt-2 text-xl font-semibold tracking-tight text-gray-900 dark:text-slate-100">
                @yield('title')
            </h1>

            <p class="mt-2 max-w-md text-sm text-gray-500 dark:text-slate-400">
                @yield('message')
            </p>

            @if (! empty($__env->yieldContent('show_home', '1')))
                <a href="/"
                    class="mt-8 inline-block rounded-md bg-gray-800 dark:bg-indigo-600 px-5 py-2 text-sm font-medium text-white hover:bg-gray-700 dark:hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-gray-500 dark:focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-slate-950">
                    Zur Startseite
                </a>
            @endif
        </div>
    </body>
</html>
