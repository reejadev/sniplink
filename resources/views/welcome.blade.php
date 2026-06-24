<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>URL Shortener</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-gray-50 font-sans text-gray-900 antialiased dark:bg-gray-900 dark:text-gray-100">
        <div class="min-h-screen flex flex-col">
            @auth
                <livewire:layout.navigation />
            @else
                <header class="border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-800">
                    <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4 sm:px-6">
                        <a href="{{ route('home') }}" class="text-xl font-bold text-indigo-600 dark:text-indigo-400">URL Shortener</a>

                        <nav class="flex items-center gap-2 sm:gap-3" aria-label="Guest navigation">
                            <a
                                href="{{ route('login') }}"
                                class="min-h-11 rounded-md px-3 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                Login
                            </a>
                            @if (Route::has('register'))
                                <a
                                    href="{{ route('register') }}"
                                    class="min-h-11 rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white transition hover:bg-indigo-500"
                                >
                                    Register
                                </a>
                            @endif
                        </nav>
                    </div>
                </header>
            @endauth

            <main class="flex flex-1 items-center justify-center px-4 py-10 sm:px-6 sm:py-12">
                <div class="w-full max-w-2xl">
                    <div class="mb-8 text-center sm:mb-10">
                        <h1 class="text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl dark:text-white">
                            Shorten any URL instantly
                        </h1>
                        <p class="mt-3 text-base text-gray-600 dark:text-gray-400">
                            Paste a long URL below and get a short, shareable link in seconds.
                        </p>
                        @guest
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                Sign up to track clicks, view analytics, and generate QR codes.
                            </p>
                        @else
                            <p class="mt-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                                Welcome, {{ auth()->user()->name }}.
                            </p>
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                                New links are saved to your dashboard automatically.
                            </p>
                        @endguest
                    </div>

                    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm sm:p-8 dark:border-gray-700 dark:bg-gray-800">
                        <livewire:create-short-url />
                    </div>

                    @guest
                        <div class="mt-5 text-center text-sm text-gray-600 dark:text-gray-400">
                            <a href="{{ route('register') }}" class="font-semibold text-indigo-600 transition hover:text-indigo-500 dark:text-indigo-400">
                                Create a free account
                            </a>
                            <span> for click tracking and QR code tools.</span>
                        </div>
                    @endguest
                </div>
            </main>

            <footer class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                URL Shortener
            </footer>
        </div>
    </body>
</html>
