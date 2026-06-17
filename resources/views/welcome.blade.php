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
    <body class="antialiased font-sans bg-gray-50 dark:bg-gray-900 text-gray-900 dark:text-gray-100">
        <div class="min-h-screen flex flex-col">
            <header class="border-b border-gray-200 dark:border-gray-800 bg-white dark:bg-gray-800">
                <div class="max-w-4xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">
                    <h1 class="text-xl font-bold text-indigo-600 dark:text-indigo-400">URL Shortener</h1>

                    <nav class="flex items-center gap-3">
                        @auth
                            <a
                                href="{{ route('home') }}"
                                class="rounded-lg px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition"
                            >
                                Home
                            </a>
                            <a
                                href="{{ route('dashboard') }}"
                                class="rounded-lg px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition"
                            >
                                Dashboard
                            </a>
                        @else
                            <a
                                href="{{ route('login') }}"
                                class="rounded-lg px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition"
                            >
                                Login
                            </a>
                            @if (Route::has('register'))
                                <a
                                    href="{{ route('register') }}"
                                    class="rounded-lg px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-500 transition"
                                >
                                    Register
                                </a>
                            @endif
                        @endauth
                    </nav>
                </div>
            </header>

            <main class="flex-1 flex items-center justify-center px-4 sm:px-6 py-12">
                <div class="w-full max-w-2xl">
                    <div class="text-center mb-10">
                        <h2 class="text-3xl sm:text-4xl font-bold tracking-tight text-gray-900 dark:text-white">
                            Shorten your links
                        </h2>
                        <p class="mt-3 text-gray-600 dark:text-gray-400">
                            Paste a long URL below and get a short, shareable link in seconds.
                        </p>
                    </div>

                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg border border-gray-200 dark:border-gray-700 p-6 sm:p-8">
                        <livewire:create-short-url />
                    </div>
                </div>
            </main>

            <footer class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                URL Shortener &mdash; Laravel v{{ Illuminate\Foundation\Application::VERSION }}
            </footer>
        </div>
    </body>
</html>
