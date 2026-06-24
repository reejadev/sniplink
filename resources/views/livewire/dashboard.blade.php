<?php

use App\Services\QrCodeService;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

new #[Layout('layouts.app')] class extends Component
{
    /**
     * @var Collection<int, \App\Models\Url>
     */
    public Collection $urls;

    public ?int $confirmingDeletion = null;

    public ?int $showingQrCode = null;

    public string $qrCodeSvg = '';

    public function mount(): void
    {
        $this->loadUrls();
    }

    #[On('url-created')]
    public function loadUrls(): void
    {
        $this->urls = auth()->user()
            ->urls()
            ->withCount('clicks')
            ->latest()
            ->get();
    }

    public function confirmDelete(int $urlId): void
    {
        $this->confirmingDeletion = $urlId;
    }

    public function deleteUrl(): void
    {
        if ($this->confirmingDeletion === null) {
            return;
        }

        $url = auth()->user()
            ->urls()
            ->whereKey($this->confirmingDeletion)
            ->first();

        if (! $url) {
            $this->confirmingDeletion = null;
            session()->flash('error', 'Unable to delete URL');

            return;
        }

        $url->delete();

        $this->loadUrls();
        $this->confirmingDeletion = null;

        session()->flash('success', 'URL deleted successfully');
    }

    public function cancelDelete(): void
    {
        $this->confirmingDeletion = null;
    }

    public function showQrCode(int $urlId, QrCodeService $qrCodeService): void
    {
        $url = auth()->user()
            ->urls()
            ->whereKey($urlId)
            ->first();

        if (! $url) {
            session()->flash('error', 'Unable to generate QR code');

            return;
        }

        $this->qrCodeSvg = $qrCodeService->generateQrCodeForUrl($url);
        $this->showingQrCode = $urlId;
    }

    public function closeQrCode(): void
    {
        $this->showingQrCode = null;
        $this->qrCodeSvg = '';
    }

    public function downloadQrCode(int $urlId, QrCodeService $qrCodeService): StreamedResponse
    {
        $url = auth()->user()
            ->urls()
            ->whereKey($urlId)
            ->firstOrFail();

        return response()->streamDownload(
            fn () => print($qrCodeService->generatePngQrCodeForUrl($url)),
            "qr-{$url->short_code}.png",
            ['Content-Type' => 'image/png']
        );
    }

    public function getFullUrl(string $shortCode): string
    {
        return url($shortCode);
    }
}; ?>

<div>
    <x-slot name="header">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                    My URLs
                </h2>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    You have {{ $urls->count() }} shortened {{ Str::plural('URL', $urls->count()) }}
                </p>
            </div>

            <a
                href="{{ url('/') }}"
                wire:navigate
                class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800"
            >
                Create New URL
            </a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div
                    x-data="{ show: true }"
                    x-init="setTimeout(() => show = false, 3000)"
                    x-show="show"
                    x-transition
                    class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700 dark:border-green-800 dark:bg-green-900/20 dark:text-green-300"
                >
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div
                    x-data="{ show: true }"
                    x-init="setTimeout(() => show = false, 3000)"
                    x-show="show"
                    x-transition
                    class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300"
                >
                    {{ session('error') }}
                </div>
            @endif

            @if ($urls->isNotEmpty())
                <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="hidden overflow-x-auto md:block">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-900/40">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Original URL</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Short URL</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Copy</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Clicks</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Created</th>
                                    <th scope="col" class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($urls as $url)
                                    @php($fullUrl = $this->getFullUrl($url->short_code))

                                    <tr class="transition hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                        <td class="max-w-xs px-6 py-4 text-sm text-gray-900 dark:text-gray-100">
                                            <span title="{{ $url->original_url }}">
                                                {{ Str::limit($url->original_url, 50) }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm font-medium text-indigo-600 dark:text-indigo-400">
                                            <a href="{{ $fullUrl }}" target="_blank" rel="noopener noreferrer" class="hover:underline">
                                                {{ $fullUrl }}
                                            </a>
                                        </td>
                                        <td class="px-6 py-4 text-sm">
                                            <div
                                                x-data="{ copied: false, copy(text) { navigator.clipboard.writeText(text).then(() => { this.copied = true; setTimeout(() => this.copied = false, 2000); }); } }"
                                                class="relative inline-flex"
                                            >
                                                <button
                                                    type="button"
                                                    x-on:click="copy(@js($fullUrl))"
                                                    class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus:ring-offset-gray-800"
                                                >
                                                    Copy
                                                </button>
                                                <span
                                                    x-cloak
                                                    x-show="copied"
                                                    x-transition
                                                    class="absolute -top-9 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-md bg-gray-900 px-2 py-1 text-xs font-medium text-white shadow"
                                                >
                                                    Copied!
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-700 dark:text-gray-300">
                                            {{ $url->clicks_count }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-700 dark:text-gray-300">
                                            {{ $url->created_at->diffForHumans() }}
                                        </td>
                                        <td class="px-6 py-4 text-right text-sm">
                                            <a
                                                href="{{ route('url.analytics', $url) }}"
                                                wire:navigate
                                                class="me-2 inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus:ring-offset-gray-800"
                                            >
                                                Analytics
                                            </a>
                                            <button
                                                type="button"
                                                wire:click="showQrCode({{ $url->id }})"
                                                class="me-2 inline-flex items-center rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-700 shadow-sm transition hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 dark:border-emerald-900/60 dark:bg-emerald-900/20 dark:text-emerald-300 dark:hover:bg-emerald-900/40 dark:focus:ring-offset-gray-800"
                                            >
                                                QR
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="confirmDelete({{ $url->id }})"
                                                class="inline-flex items-center rounded-md bg-red-600 px-3 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-red-500 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800"
                                            >
                                                Delete
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="divide-y divide-gray-200 md:hidden dark:divide-gray-700">
                        @foreach ($urls as $url)
                            @php($fullUrl = $this->getFullUrl($url->short_code))

                            <div class="space-y-4 p-4 transition hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Original URL</p>
                                    <p class="mt-1 break-words text-sm text-gray-900 dark:text-gray-100" title="{{ $url->original_url }}">
                                        {{ Str::limit($url->original_url, 50) }}
                                    </p>
                                </div>

                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Short URL</p>
                                    <a href="{{ $fullUrl }}" target="_blank" rel="noopener noreferrer" class="mt-1 block break-words text-sm font-medium text-indigo-600 hover:underline dark:text-indigo-400">
                                        {{ $fullUrl }}
                                    </a>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div class="text-sm text-gray-700 dark:text-gray-300">
                                        <span class="font-semibold">{{ $url->clicks_count }}</span> clicks
                                    </div>
                                    <div class="text-sm text-gray-700 dark:text-gray-300">
                                        {{ $url->created_at->diffForHumans() }}
                                    </div>
                                </div>

                                <div class="flex items-center gap-3">
                                    <a
                                        href="{{ route('url.analytics', $url) }}"
                                        wire:navigate
                                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus:ring-offset-gray-800"
                                    >
                                        Analytics
                                    </a>

                                    <button
                                        type="button"
                                        wire:click="showQrCode({{ $url->id }})"
                                        class="inline-flex items-center rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-700 shadow-sm transition hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 dark:border-emerald-900/60 dark:bg-emerald-900/20 dark:text-emerald-300 dark:hover:bg-emerald-900/40 dark:focus:ring-offset-gray-800"
                                    >
                                        QR
                                    </button>

                                    <div
                                        x-data="{ copied: false, copy(text) { navigator.clipboard.writeText(text).then(() => { this.copied = true; setTimeout(() => this.copied = false, 2000); }); } }"
                                        class="relative"
                                    >
                                        <button
                                            type="button"
                                            x-on:click="copy(@js($fullUrl))"
                                            class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus:ring-offset-gray-800"
                                        >
                                            Copy
                                        </button>
                                        <span
                                            x-cloak
                                            x-show="copied"
                                            x-transition
                                            class="absolute -top-9 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-md bg-gray-900 px-2 py-1 text-xs font-medium text-white shadow"
                                        >
                                            Copied!
                                        </span>
                                    </div>

                                    <button
                                        type="button"
                                        wire:click="confirmDelete({{ $url->id }})"
                                        class="inline-flex items-center rounded-md bg-red-600 px-3 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-red-500 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800"
                                    >
                                        Delete
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="rounded-lg border border-gray-200 bg-white px-6 py-16 text-center shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-indigo-50 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-300">
                        <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 6.364 6.364l-1.768 1.768a4.5 4.5 0 0 1-6.364 0" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.81 15.312a4.5 4.5 0 0 1-6.364-6.364L6.214 7.18a4.5 4.5 0 0 1 6.364 0" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 12 7.5 0" />
                        </svg>
                    </div>
                    <h3 class="mt-5 text-base font-semibold text-gray-900 dark:text-gray-100">
                        You haven't created any short URLs yet
                    </h3>
                    <div class="mt-6">
                        <a
                            href="{{ url('/') }}"
                            wire:navigate
                            class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800"
                        >
                            Create Your First URL
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if ($confirmingDeletion !== null)
        @php($urlPendingDeletion = $urls->firstWhere('id', $confirmingDeletion))

        <div
            x-data
            x-on:keydown.escape.window="$wire.cancelDelete()"
            class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6 sm:px-0"
            role="dialog"
            aria-modal="true"
        >
            <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" wire:click="cancelDelete"></div>

            <div class="relative w-full max-w-md rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800">
                <div class="flex items-start gap-4">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-300">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12V16.5z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">
                            Delete URL
                        </h3>
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                            Are you sure you want to delete this URL? This action cannot be undone.
                        </p>
                        @if ($urlPendingDeletion)
                            <p class="mt-3 break-words rounded-md bg-gray-50 px-3 py-2 text-sm font-medium text-gray-800 dark:bg-gray-900 dark:text-gray-200">
                                {{ $this->getFullUrl($urlPendingDeletion->short_code) }}
                            </p>
                        @endif
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        wire:click="cancelDelete"
                        class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus:ring-offset-gray-800"
                    >
                        Cancel
                    </button>
                    <button
                        type="button"
                        wire:click="deleteUrl"
                        wire:loading.attr="disabled"
                        wire:target="deleteUrl"
                        class="rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-red-500 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 dark:focus:ring-offset-gray-800"
                    >
                        Delete
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($showingQrCode !== null)
        @php($urlShowingQr = $urls->firstWhere('id', $showingQrCode))

        <div
            x-data
            x-on:keydown.escape.window="$wire.closeQrCode()"
            class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6 sm:px-0"
            role="dialog"
            aria-modal="true"
        >
            <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" wire:click="closeQrCode"></div>

            <div class="relative w-full max-w-lg rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800">
                @if ($urlShowingQr)
                    <div class="text-center">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">QR Code</h3>
                        <p class="mt-2 break-words text-sm font-medium text-indigo-600 dark:text-indigo-400">
                            {{ $this->getFullUrl($urlShowingQr->short_code) }}
                        </p>

                        <div class="mx-auto mt-5 flex w-full max-w-xs items-center justify-center rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700">
                            <div class="h-[300px] w-[300px] max-w-full [&>svg]:h-full [&>svg]:w-full">
                                {!! $qrCodeSvg !!}
                            </div>
                        </div>

                        <p class="mt-4 text-sm text-gray-600 dark:text-gray-300">
                            Scan this QR code to open the shortened URL. QR scans are tracked separately from regular clicks.
                        </p>

                        <p class="mt-2 text-sm font-medium text-gray-700 dark:text-gray-200">
                            {{ $urlShowingQr->getQrScansCount() }} {{ Str::plural('QR scan', $urlShowingQr->getQrScansCount()) }} tracked
                        </p>
                    </div>

                    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            wire:click="closeQrCode"
                            class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus:ring-offset-gray-800"
                        >
                            Close
                        </button>
                        <button
                            type="button"
                            wire:click="downloadQrCode({{ $urlShowingQr->id }})"
                            class="inline-flex items-center justify-center rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800"
                        >
                            Download QR Code
                        </button>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
