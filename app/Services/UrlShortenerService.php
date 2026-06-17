<?php

namespace App\Services;

use App\Models\Url;
use InvalidArgumentException;
use RuntimeException;

class UrlShortenerService
{
    private const CHARSET = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

    private const CODE_LENGTH = 6;

    private const MAX_ATTEMPTS = 5;

    public function generateShortCode(): string
    {
        $code = '';

        for ($i = 0; $i < self::CODE_LENGTH; $i++) {
            $code .= self::CHARSET[random_int(0, strlen(self::CHARSET) - 1)];
        }

        return $code;
    }

    public function ensureUniqueShortCode(): string
    {
        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $code = $this->generateShortCode();

            if (! Url::where('short_code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException('Unable to generate a unique short code. Please try again.');
    }

    public function createShortUrl(string $originalUrl, ?int $userId = null): Url
    {
        $this->validateUrl($originalUrl);

        $shortCode = $this->ensureUniqueShortCode();

        return Url::create([
            'user_id' => $userId,
            'original_url' => $originalUrl,
            'short_code' => $shortCode,
        ]);
    }

    private function validateUrl(string $url): void
    {
        if (! preg_match('/^https?:\/\//', $url)) {
            throw new InvalidArgumentException('The URL must start with http:// or https://.');
        }

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException('The URL must be a valid format.');
        }
    }
}
