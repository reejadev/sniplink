<?php

use App\Models\Url;
use App\Models\UrlClick;
use App\Models\User;

test('url can be created with factory', function () {
    $url = Url::factory()->create([
        'original_url' => 'https://example.com',
        'short_code' => 'abc123',
    ]);

    expect($url->original_url)->toBe('https://example.com')
        ->and($url->short_code)->toBe('abc123')
        ->and($url->user_id)->toBeNull();
});

test('url can be associated with a user', function () {
    $user = User::factory()->create();
    $url = Url::factory()->forUser($user)->create();

    expect($url->user)->toBeInstanceOf(User::class)
        ->and($url->user->id)->toBe($user->id);
});

test('url has many clicks relationship', function () {
    $url = Url::factory()->create();
    $clicks = UrlClick::factory()->count(3)->for($url)->create();

    expect($url->clicks)->toHaveCount(3)
        ->and($url->clicks->first())->toBeInstanceOf(UrlClick::class)
        ->and($url->clicks->pluck('id')->all())->toEqual($clicks->pluck('id')->all());
});

test('url click belongs to url', function () {
    $url = Url::factory()->create();
    $click = UrlClick::factory()->for($url)->create();

    expect($click->url)->toBeInstanceOf(Url::class)
        ->and($click->url->id)->toBe($url->id);
});

test('get clicks count returns total clicks', function () {
    $url = Url::factory()->create();
    UrlClick::factory()->count(2)->for($url)->create();
    UrlClick::factory()->qrScan()->for($url)->create();

    expect($url->getClicksCount())->toBe(3);
});

test('get total clicks count returns all clicks', function () {
    $url = Url::factory()->create();
    UrlClick::factory()->count(2)->for($url)->create();
    UrlClick::factory()->qrScan()->for($url)->create();

    expect($url->getTotalClicksCount())->toBe(3);
});

test('get regular clicks count returns only non qr clicks', function () {
    $url = Url::factory()->create();
    UrlClick::factory()->count(2)->for($url)->create();
    UrlClick::factory()->qrScan()->for($url)->create();

    expect($url->getRegularClicksCount())->toBe(2);
});

test('get qr scans count returns only qr scan clicks', function () {
    $url = Url::factory()->create();
    UrlClick::factory()->count(2)->for($url)->create();
    UrlClick::factory()->qrScan()->for($url)->create();

    expect($url->getQrScansCount())->toBe(1);
});

test('get clicks percentage returns regular and qr percentages', function () {
    $url = Url::factory()->create();
    UrlClick::factory()->count(3)->for($url)->create();
    UrlClick::factory()->count(2)->qrScan()->for($url)->create();

    expect($url->getClicksPercentage())->toBe([
        'regular' => 60,
        'qr' => 40,
    ]);
});

test('get clicks percentage returns zeroes when url has no clicks', function () {
    $url = Url::factory()->create();

    expect($url->getClicksPercentage())->toBe([
        'regular' => 0,
        'qr' => 0,
    ]);
});

test('deleting url cascades to url clicks', function () {
    $url = Url::factory()->create();
    UrlClick::factory()->count(2)->for($url)->create();

    $url->delete();

    expect(UrlClick::where('url_id', $url->id)->count())->toBe(0);
});

test('deleting user sets url user_id to null', function () {
    $user = User::factory()->create();
    $url = Url::factory()->forUser($user)->create();

    expect($url->user_id)->toBe($user->id);

    $user->delete();
    $url->refresh();

    expect($url->user_id)->toBeNull();
});
