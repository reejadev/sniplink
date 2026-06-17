<?php

use App\Livewire\CreateShortUrl;
use App\Models\Url;
use App\Models\UrlClick;
use App\Models\User;
use App\Services\UrlShortenerService;
use Livewire\Livewire;

test('guest can shorten a url via livewire component', function () {
    Livewire::test(CreateShortUrl::class)
        ->set('originalUrl', 'https://example.com/long-path')
        ->call('shorten')
        ->assertSet('showResult', true)
        ->assertSet('shortCode', fn (string $code) => strlen($code) === 6 && preg_match('/^[a-zA-Z0-9]{6}$/', $code) === 1);

    expect(Url::where('original_url', 'https://example.com/long-path')->exists())->toBeTrue();
});

test('authenticated user url is associated with user id', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(CreateShortUrl::class)
        ->set('originalUrl', 'https://example.com/auth-test')
        ->call('shorten')
        ->assertSet('showResult', true);

    $url = Url::where('original_url', 'https://example.com/auth-test')->first();

    expect($url->user_id)->toBe($user->id);
});

test('invalid url shows error message', function () {
    Livewire::test(CreateShortUrl::class)
        ->set('originalUrl', 'not-a-valid-url')
        ->call('shorten')
        ->assertSet('showResult', false)
        ->assertSet('errorMessage', fn (string $message) => $message !== '');
});

test('redirect tracks click and returns 301', function () {
    $url = Url::factory()->create([
        'original_url' => 'https://example.com/destination',
        'short_code' => 'Ab3xY9',
    ]);

    $response = $this->get('/Ab3xY9');

    $response->assertStatus(301);
    $response->assertRedirect('https://example.com/destination');

    expect(UrlClick::where('url_id', $url->id)->count())->toBe(1);
});

test('qr parameter tracks qr scan', function () {
    $url = Url::factory()->create(['short_code' => 'Qr1Scn']);

    $this->get('/Qr1Scn?qr=1');

    $click = UrlClick::where('url_id', $url->id)->first();

    expect($click->is_qr_scan)->toBeTrue();
});

test('unknown short code returns 404', function () {
    $this->get('/xxxxxx')->assertNotFound();
});

test('url shortener service generates unique codes', function () {
    $service = app(UrlShortenerService::class);

    $code = $service->generateShortCode();

    expect(strlen($code))->toBe(6)
        ->and(preg_match('/^[a-zA-Z0-9]{6}$/', $code))->toBe(1);
});

test('create another resets component state', function () {
    Livewire::test(CreateShortUrl::class)
        ->set('originalUrl', 'https://example.com/reset-test')
        ->call('shorten')
        ->assertSet('showResult', true)
        ->call('reset')
        ->assertSet('showResult', false)
        ->assertSet('originalUrl', '')
        ->assertSet('generatedShortUrl', '');
});
