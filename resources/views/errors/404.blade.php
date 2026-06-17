<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Link Not Found - {{ config('app.name', 'URL Shortener') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="antialiased font-sans bg-gray-50 dark:bg-gray-900">
        <div class="min-h-screen flex flex-col items-center justify-center px-4">
            <div class="text-center max-w-md">
                <p class="text-6xl font-bold text-indigo-600 dark:text-indigo-400">404</p>
                <h1 class="mt-4 text-2xl font-semibold text-gray-900 dark:text-white">Link not found</h1>
                <p class="mt-2 text-gray-600 dark:text-gray-400">
                    The short link you're looking for doesn't exist or may have been removed.
                </p>
                <a
                    href="{{ url('/') }}"
                    class="mt-6 inline-block rounded-lg bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 transition"
                >
                    Go to Home
                </a>
            </div>
        </div>
    </body>
</html>
