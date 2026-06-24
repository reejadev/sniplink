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

    public bool $canSubmit = false;

    /**
     * @return array<string, list<string>>
     */
    protected function rules(): array
    {
        return [
            'originalUrl' => ['required', 'url', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'originalUrl.required' => 'URL is required',
            'originalUrl.url' => 'Please enter a valid URL',
            'originalUrl.max' => 'URL is too long (max 2000 characters)',
        ];
    }

    public function updatedOriginalUrl(): void
    {
        $this->showResult = false;
        $this->generatedShortUrl = '';
        $this->shortCode = '';
        $this->errorMessage = '';

        try {
            $this->validateOnly('originalUrl');
            $this->canSubmit = true;
        } catch (ValidationException $e) {
            $this->canSubmit = false;
            $this->errorMessage = $e->validator->errors()->first('originalUrl');
        }
    }

    public function shorten(UrlShortenerService $urlShortener): void
    {
        $this->errorMessage = '';

        try {
            $this->validate();
        } catch (ValidationException $e) {
            $this->canSubmit = false;
            $this->errorMessage = $e->validator->errors()->first('originalUrl');

            return;
        }

        try {
            $url = $urlShortener->createShortUrl($this->originalUrl, auth()->id());

            $this->shortCode = $url->short_code;
            $this->generatedShortUrl = url($this->shortCode);
            $this->showResult = true;
            $this->canSubmit = false;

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
            $this->canSubmit = false;

            return;
        }

        parent::reset(...$properties);
    }
}; ?>

<div class="mx-auto w-full max-w-xl">
    @if (! $showResult)
        <div class="space-y-5">
            <div>
                <label for="originalUrl" class="mb-2 block text-sm font-semibold text-gray-800 dark:text-gray-200">
                    Enter your long URL
                </label>
                <input
                    id="originalUrl"
                    type="url"
                    wire:model.live.debounce.500ms="originalUrl"
                    placeholder="https://example.com/your-long-url"
                    aria-describedby="originalUrl-error"
                    class="min-h-12 w-full rounded-md border border-gray-300 bg-white px-4 py-3 text-base text-gray-900 shadow-sm transition placeholder:text-gray-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100"
                />
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                    Paste a full URL including https:// or http://.
                </p>
            </div>

            @if ($errorMessage)
                <div id="originalUrl-error" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300">
                    {{ $errorMessage }}
                </div>
            @endif

            <button
                type="button"
                wire:click="shorten"
                wire:loading.attr="disabled"
                wire:target="shorten"
                @disabled(! $canSubmit)
                class="flex min-h-12 w-full items-center justify-center gap-2 rounded-md bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 dark:focus:ring-offset-gray-800"
            >
                <svg wire:loading wire:target="shorten" class="h-5 w-5 animate-spin text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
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
            class="space-y-5"
        >
            <div class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700 dark:border-green-800 dark:bg-green-900/20 dark:text-green-300">
                Your short URL is ready!
            </div>

            <div>
                <label for="generatedShortUrl" class="mb-2 block text-sm font-semibold text-gray-800 dark:text-gray-200">
                    Short URL
                </label>
                <input
                    id="generatedShortUrl"
                    type="text"
                    readonly
                    value="{{ $generatedShortUrl }}"
                    class="min-h-12 w-full rounded-md border border-gray-300 bg-gray-50 px-4 py-3 text-base text-gray-900 focus:outline-none dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100"
                />
            </div>

            @guest
                <div class="rounded-md border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-800 dark:border-indigo-900/60 dark:bg-indigo-900/20 dark:text-indigo-200">
                    Want analytics? <a href="{{ route('register') }}" class="font-semibold underline underline-offset-2">Sign up free</a> to track clicks and generate QR codes.
                </div>
            @endguest

            <div class="flex flex-col gap-3 sm:flex-row">
                <button
                    type="button"
                    x-on:click="copyUrl()"
                    class="flex min-h-12 flex-1 items-center justify-center gap-2 rounded-md bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800"
                >
                    <span x-show="!copied">Copy to Clipboard</span>
                    <span x-show="copied" x-cloak>Copied!</span>
                </button>

                <button
                    type="button"
                    wire:click="reset"
                    class="min-h-12 flex-1 rounded-md border border-gray-300 bg-white px-4 py-3 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus:ring-offset-gray-800"
                >
                    Create Another
                </button>
            </div>
        </div>
    @endif
</div>
