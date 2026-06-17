<?php

namespace App\Livewire;

use App\Services\UrlShortenerService;
use Exception;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class CreateShortUrl extends Component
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
        } catch (Exception $e) {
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

    public function render()
    {
        return view('livewire.create-short-url');
    }
}
