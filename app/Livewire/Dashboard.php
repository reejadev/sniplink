<?php

namespace App\Livewire;

use Illuminate\Database\Eloquent\Collection;
use Throwable;
use Livewire\Attributes\On;
use Livewire\Component;

class Dashboard extends Component
{
    /**
     * @var Collection<int, \App\Models\Url>
     */
    public Collection $urls;

    public ?int $confirmingDeletion = null;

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

        try {
            $url = auth()->user()
                ->urls()
                ->whereKey($this->confirmingDeletion)
                ->firstOrFail();

            $url->delete();
        } catch (Throwable) {
            $this->confirmingDeletion = null;
            session()->flash('error', 'Unable to delete URL');

            return;
        }

        $this->loadUrls();
        $this->confirmingDeletion = null;

        session()->flash('success', 'URL deleted successfully');
    }

    public function cancelDelete(): void
    {
        $this->confirmingDeletion = null;
    }

    public function getFullUrl(string $shortCode): string
    {
        return url($shortCode);
    }

    public function render()
    {
        return view('livewire.dashboard')
            ->layout('layouts.app');
    }
}
