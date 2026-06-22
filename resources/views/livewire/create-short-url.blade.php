<?php

use App\Services\UrlShortenerService;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

new class extends Component
{
    public string $originalUrl = '';

    public string $generatedShortUrl = '';

    public string $shortCode = '';

    public string $errorMessage = '';

    public bool $showResult = false;

    public function shorten(UrlShortenerService $urlShortener): void
    {
        $this->errorMessage = '';

        try {
            $this->validate([
                'originalUrl' => ['required', 'url', 'max:2000'],
            ]);
        } catch (ValidationException $e) {
            $this->errorMessage = $e->validator->errors()->first('originalUrl');

            return;
        }

        try {
            $url = $urlShortener->createShortUrl($this->originalUrl, auth()->id());

            $this->shortCode = $url->short_code;
            $this->generatedShortUrl = url($this->shortCode);
            $this->showResult = true;

            if (auth()->check()) {
                $this->dispatch('url-created');
            }

            $this->dispatch('url-generated');
        } catch (\Exception $e) {
            $this->errorMessage = $e->getMessage();
            $this->showResult = false;
        }
    }

    public function reset(...$properties): void
    {
        if (empty($properties)) {
            $this->originalUrl = '';
            $this->generatedShortUrl = '';
            $this->shortCode = '';
            $this->errorMessage = '';
            $this->showResult = false;

            return;
        }

        parent::reset(...$properties);
    }
}; ?>

<div class="w-full max-w-xl mx-auto">
    @if (! $showResult)
        <div class="space-y-4">
            <div>
                <label for="originalUrl" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Enter your long URL
                </label>
                <input
                    id="originalUrl"
                    type="url"
                    wire:model="originalUrl"
                    placeholder="https://example.com/your-long-url"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-4 py-3 text-gray-900 dark:text-gray-100 placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none transition"
                />
            </div>

            @if ($errorMessage)
                <div class="rounded-lg bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 px-4 py-3 text-sm text-red-700 dark:text-red-400">
                    {{ $errorMessage }}
                </div>
            @endif

            <button
                type="button"
                wire:click="shorten"
                wire:loading.attr="disabled"
                wire:target="shorten"
                class="w-full flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed transition"
            >
                <svg wire:loading wire:target="shorten" class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span wire:loading.remove wire:target="shorten">Shorten URL</span>
                <span wire:loading wire:target="shorten">Shortening...</span>
            </button>
        </div>
    @else
        <div
            x-data="{
                copied: false,
                copyUrl() {
                    navigator.clipboard.writeText('{{ $generatedShortUrl }}').then(() => {
                        this.copied = true;
                        setTimeout(() => this.copied = false, 2000);
                    });
                }
            }"
            class="space-y-4"
        >
            <div class="rounded-lg bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 px-4 py-3 text-sm text-green-700 dark:text-green-400">
                Your short URL is ready!
            </div>

            <div>
                <label for="generatedShortUrl" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                    Short URL
                </label>
                <input
                    id="generatedShortUrl"
                    type="text"
                    readonly
                    value="{{ $generatedShortUrl }}"
                    class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800 px-4 py-3 text-gray-900 dark:text-gray-100 focus:outline-none"
                />
            </div>

            <div class="flex flex-col sm:flex-row gap-3">
                <button
                    type="button"
                    x-on:click="copyUrl()"
                    class="flex-1 flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition"
                >
                    <span x-show="!copied">Copy to Clipboard</span>
                    <span x-show="copied" x-cloak>Copied!</span>
                </button>

                <button
                    type="button"
                    wire:click="reset"
                    class="flex-1 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-4 py-3 text-sm font-semibold text-gray-700 dark:text-gray-300 shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition"
                >
                    Create Another
                </button>
            </div>
        </div>
    @endif
</div>
