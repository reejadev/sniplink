<?php

use App\Models\Url;
use App\Services\QrCodeService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

new #[Layout('layouts.app')] class extends Component
{
    public Url $url;

    public int $urlId;

    public int $totalClicks = 0;

    public int $regularClicks = 0;

    public int $qrScans = 0;

    /**
     * @var array{regular: int, qr: int}
     */
    public array $clickPercentages = [
        'regular' => 0,
        'qr' => 0,
    ];

    /**
     * @var Collection<int, \App\Models\UrlClick>
     */
    public Collection $recentClicks;

    /**
     * @var array<int, array{date: string, label: string, total: int, regular: int, qr: int}>
     */
    public array $clicksPerDay = [];

    public bool $confirmingDeletion = false;

    public string $qrCodeSvg = '';

    public bool $showQrCodeModal = false;

    public function mount(int $urlId): void
    {
        $this->urlId = $urlId;

        $this->url = Url::query()->findOrFail($urlId);

        abort_unless($this->url->user_id === auth()->id(), 403);

        $this->loadAnalytics();
    }

    public function loadAnalytics(): void
    {
        $this->url->refresh();

        $this->totalClicks = $this->url->getTotalClicksCount();
        $this->regularClicks = $this->url->getRegularClicksCount();
        $this->qrScans = $this->url->getQrScansCount();
        $this->clickPercentages = $this->url->getClicksPercentage();

        $this->recentClicks = $this->url->clicks()
            ->select(['id', 'url_id', 'ip_address', 'user_agent', 'is_qr_scan', 'clicked_at'])
            ->latest('clicked_at')
            ->limit(50)
            ->get();

        $dailyRows = $this->url->clicks()
            ->select(['id', 'url_id', 'is_qr_scan', 'clicked_at'])
            ->where('clicked_at', '>=', now()->subDays(6)->startOfDay())
            ->get()
            ->groupBy(fn ($click) => $click->clicked_at->toDateString());

        $this->clicksPerDay = collect(range(6, 0))
            ->map(function (int $daysAgo) use ($dailyRows): array {
                $date = now()->subDays($daysAgo)->startOfDay();
                $clicks = $dailyRows->get($date->toDateString(), collect());

                return [
                    'date' => $date->toDateString(),
                    'label' => $date->format('l, M j'),
                    'total' => $clicks->count(),
                    'regular' => $clicks->where('is_qr_scan', false)->count(),
                    'qr' => $clicks->where('is_qr_scan', true)->count(),
                ];
            })
            ->all();
    }

    public function confirmDelete(): void
    {
        $this->confirmingDeletion = true;
    }

    public function cancelDelete(): void
    {
        $this->confirmingDeletion = false;
    }

    public function deleteUrl(): void
    {
        $url = auth()->user()
            ->urls()
            ->whereKey($this->urlId)
            ->first();

        if (! $url) {
            abort(403);
        }

        $url->delete();

        session()->flash('success', 'URL deleted successfully');

        $this->redirectRoute('dashboard', navigate: true);
    }

    public function generateQrCode(QrCodeService $qrCodeService): void
    {
        $this->qrCodeSvg = $qrCodeService->generateQrCodeForUrl($this->url);
        $this->showQrCodeModal = true;
    }

    public function downloadQrCode(QrCodeService $qrCodeService): StreamedResponse
    {
        return response()->streamDownload(
            fn () => print($qrCodeService->generatePngQrCodeForUrl($this->url)),
            "qr-{$this->url->short_code}.png",
            ['Content-Type' => 'image/png']
        );
    }

    public function closeQrModal(): void
    {
        $this->showQrCodeModal = false;
        $this->qrCodeSvg = '';
    }

    public function getFullUrl(): string
    {
        return url($this->url->short_code);
    }

    public function percentage(int $value): int
    {
        return match ($value) {
            $this->regularClicks => $this->clickPercentages['regular'],
            $this->qrScans => $this->clickPercentages['qr'],
            default => $this->totalClicks === 0 ? 0 : (int) round(($value / $this->totalClicks) * 100),
        };
    }

    public function formatClickedAt(?Carbon $clickedAt): string
    {
        return $clickedAt?->format('M j, Y \a\t g:i A') ?? 'Unknown';
    }
}; ?>

<div>
    <x-slot name="header">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="min-w-0">
                <a href="{{ route('dashboard') }}" wire:navigate class="text-sm font-medium text-indigo-600 transition hover:text-indigo-500 dark:text-indigo-400 dark:hover:text-indigo-300">
                    &larr; Back to Dashboard
                </a>
                <h2 class="mt-2 text-xl font-semibold leading-tight text-gray-800 dark:text-gray-200">
                    URL Analytics
                </h2>
                <p class="mt-1 break-words text-sm text-gray-500 dark:text-gray-400" title="{{ $url->original_url }}">
                    {{ Str::limit($url->original_url, 90) }}
                </p>
            </div>

            <div
                x-data="{ copied: false, copy(text) { navigator.clipboard.writeText(text).then(() => { this.copied = true; setTimeout(() => this.copied = false, 2000); }); } }"
                class="flex flex-col gap-2 sm:flex-row sm:items-center"
            >
                <a href="{{ $this->getFullUrl() }}" target="_blank" rel="noopener noreferrer" class="break-all rounded-md bg-white px-3 py-2 text-sm font-semibold text-indigo-600 shadow-sm ring-1 ring-gray-200 transition hover:text-indigo-500 dark:bg-gray-900 dark:text-indigo-400 dark:ring-gray-700">
                    {{ $this->getFullUrl() }}
                </a>
                <button
                    type="button"
                    x-on:click="copy(@js($this->getFullUrl()))"
                    class="relative inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800"
                >
                    Copy
                    <span
                        x-cloak
                        x-show="copied"
                        x-transition
                        class="absolute -bottom-9 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-md bg-gray-900 px-2 py-1 text-xs font-medium text-white shadow"
                    >
                        Copied!
                    </span>
                </button>
                <button
                    type="button"
                    wire:click="generateQrCode"
                    class="inline-flex items-center justify-center rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800"
                >
                    Generate QR Code
                </button>
            </div>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">
            <div class="grid gap-4 md:grid-cols-3">
                <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Clicks</p>
                        <span class="rounded-md bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-600 dark:bg-gray-900 dark:text-gray-300">All</span>
                    </div>
                    <p class="mt-4 text-3xl font-semibold text-gray-900 dark:text-gray-100">{{ $totalClicks }}</p>
                </div>

                <div class="rounded-lg border border-blue-200 bg-white p-5 shadow-sm dark:border-blue-900/60 dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Regular Clicks</p>
                        <span class="rounded-md bg-blue-50 px-2 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">{{ $this->percentage($regularClicks) }}%</span>
                    </div>
                    <p class="mt-4 text-3xl font-semibold text-gray-900 dark:text-gray-100">{{ $regularClicks }}</p>
                </div>

                <div class="rounded-lg border border-green-200 bg-white p-5 shadow-sm dark:border-green-900/60 dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">QR Code Scans</p>
                        <span class="rounded-md bg-green-50 px-2 py-1 text-xs font-semibold text-green-700 dark:bg-green-900/30 dark:text-green-300">{{ $this->percentage($qrScans) }}%</span>
                    </div>
                    <p class="mt-4 text-3xl font-semibold text-gray-900 dark:text-gray-100">{{ $qrScans }}</p>
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Tracked from short URLs opened with <span class="font-mono">?qr=1</span></p>
                </div>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">Click Breakdown</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Regular Clicks: {{ $regularClicks }} ({{ $this->percentage($regularClicks) }}%)</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">QR Scans: {{ $qrScans }} ({{ $this->percentage($qrScans) }}%)</p>
                    </div>
                    <div class="flex gap-3">
                        <a href="{{ route('dashboard') }}" wire:navigate class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-700">
                            Back to Dashboard
                        </a>
                        <button type="button" wire:click="confirmDelete" class="inline-flex items-center justify-center rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-red-500">
                            Delete URL
                        </button>
                    </div>
                </div>

                <div class="mt-5 h-3 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-900">
                    <div class="flex h-full">
                        <div class="bg-blue-500" style="width: {{ $this->percentage($regularClicks) }}%"></div>
                        <div class="bg-green-500" style="width: {{ $this->percentage($qrScans) }}%"></div>
                    </div>
                </div>
            </div>

            <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">Recent Clicks</h3>
                    </div>

                    @if ($recentClicks->isNotEmpty())
                        <div class="hidden overflow-x-auto md:block">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead class="bg-gray-50 dark:bg-gray-900/40">
                                    <tr>
                                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Type</th>
                                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Date & Time</th>
                                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">Time Ago</th>
                                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">IP Address</th>
                                        <th class="px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">User Agent</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                    @foreach ($recentClicks as $click)
                                        <tr class="transition hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                            <td class="px-5 py-4 text-sm">
                                                <span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold {{ $click->is_qr_scan ? 'bg-green-50 text-green-700 dark:bg-green-900/30 dark:text-green-300' : 'bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300' }}">
                                                    {{ $click->is_qr_scan ? 'QR Scan' : 'Click' }}
                                                </span>
                                            </td>
                                            <td class="px-5 py-4 text-sm text-gray-700 dark:text-gray-300">{{ $this->formatClickedAt($click->clicked_at) }}</td>
                                            <td class="px-5 py-4 text-sm text-gray-700 dark:text-gray-300">{{ $click->clicked_at?->diffForHumans() ?? 'Unknown' }}</td>
                                            <td class="px-5 py-4 text-sm text-gray-700 dark:text-gray-300">{{ Str::limit($click->ip_address ?? 'Unknown', 24) }}</td>
                                            <td class="max-w-xs px-5 py-4 text-sm text-gray-700 dark:text-gray-300" title="{{ $click->user_agent }}">
                                                {{ Str::limit($click->user_agent ?? 'Unknown', 70) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="divide-y divide-gray-200 md:hidden dark:divide-gray-700">
                            @foreach ($recentClicks as $click)
                                <div class="space-y-2 p-5">
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold {{ $click->is_qr_scan ? 'bg-green-50 text-green-700 dark:bg-green-900/30 dark:text-green-300' : 'bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300' }}">
                                            {{ $click->is_qr_scan ? 'QR Scan' : 'Click' }}
                                        </span>
                                        <span class="text-sm text-gray-500 dark:text-gray-400">{{ $click->clicked_at?->diffForHumans() ?? 'Unknown' }}</span>
                                    </div>
                                    <p class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $this->formatClickedAt($click->clicked_at) }}</p>
                                    <p class="break-words text-sm text-gray-600 dark:text-gray-300">IP: {{ Str::limit($click->ip_address ?? 'Unknown', 24) }}</p>
                                    <p class="break-words text-sm text-gray-600 dark:text-gray-300">{{ Str::limit($click->user_agent ?? 'Unknown', 90) }}</p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="px-6 py-16 text-center">
                            <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">No clicks yet</h3>
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Share your short URL to start tracking!</p>
                        </div>
                    @endif
                </div>

                <div class="rounded-lg border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">Last 7 Days</h3>
                    <div class="mt-4 space-y-3">
                        @foreach ($clicksPerDay as $day)
                            <div class="rounded-md bg-gray-50 p-3 dark:bg-gray-900/60">
                                <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $day['label'] }}</p>
                                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                                    {{ $day['total'] }} {{ Str::plural('click', $day['total']) }}
                                    <span class="text-gray-400">({{ $day['regular'] }} regular, {{ $day['qr'] }} QR)</span>
                                </p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($confirmingDeletion)
        <div
            x-data
            x-on:keydown.escape.window="$wire.cancelDelete()"
            class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6 sm:px-0"
            role="dialog"
            aria-modal="true"
        >
            <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" wire:click="cancelDelete"></div>

            <div class="relative w-full max-w-md rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800">
                <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">Delete URL</h3>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                    Are you sure you want to delete this URL? This action cannot be undone.
                </p>
                <p class="mt-3 break-words rounded-md bg-gray-50 px-3 py-2 text-sm font-medium text-gray-800 dark:bg-gray-900 dark:text-gray-200">
                    {{ $this->getFullUrl() }}
                </p>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" wire:click="cancelDelete" class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-700">
                        Cancel
                    </button>
                    <button type="button" wire:click="deleteUrl" wire:loading.attr="disabled" wire:target="deleteUrl" class="rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-red-500 disabled:cursor-not-allowed disabled:opacity-60">
                        Delete
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($showQrCodeModal)
        <div
            x-data
            x-on:keydown.escape.window="$wire.closeQrModal()"
            class="fixed inset-0 z-50 flex items-center justify-center px-4 py-6 sm:px-0"
            role="dialog"
            aria-modal="true"
        >
            <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm" wire:click="closeQrModal"></div>

            <div class="relative w-full max-w-lg rounded-lg bg-white p-6 shadow-xl dark:bg-gray-800">
                <div class="text-center">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">QR Code</h3>
                    <p class="mt-2 break-words text-sm font-medium text-indigo-600 dark:text-indigo-400">
                        {{ $this->getFullUrl() }}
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
                        {{ $qrScans }} {{ Str::plural('QR scan', $qrScans) }} tracked
                    </p>
                </div>

                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        wire:click="closeQrModal"
                        class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-700 dark:focus:ring-offset-gray-800"
                    >
                        Close
                    </button>
                    <button
                        type="button"
                        wire:click="downloadQrCode"
                        class="inline-flex items-center justify-center rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800"
                    >
                        Download QR Code
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
