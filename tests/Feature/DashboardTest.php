<?php

use App\Models\Url;
use App\Models\UrlClick;
use App\Models\User;
use Livewire\Livewire;

test('dashboard loads authenticated users urls with click counts newest first', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $olderUrl = Url::factory()->for($user)->create([
        'original_url' => 'https://example.com/older',
        'created_at' => now()->subDay(),
    ]);
    $newerUrl = Url::factory()->for($user)->create([
        'original_url' => 'https://example.com/newer',
        'created_at' => now(),
    ]);
    $otherUrl = Url::factory()->for($otherUser)->create([
        'original_url' => 'https://example.com/other-user',
    ]);

    UrlClick::factory()->count(2)->for($olderUrl)->create();
    UrlClick::factory()->count(3)->for($newerUrl)->create();

    Livewire::actingAs($user)
        ->test('dashboard')
        ->assertSet('urls.0.id', $newerUrl->id)
        ->assertSet('urls.0.clicks_count', 3)
        ->assertSet('urls.1.id', $olderUrl->id)
        ->assertSet('urls.1.clicks_count', 2)
        ->assertDontSee($otherUrl->original_url);
});

test('authenticated user can delete their own url from dashboard', function () {
    $user = User::factory()->create();
    $url = Url::factory()->for($user)->create();

    UrlClick::factory()->count(2)->for($url)->create();

    Livewire::actingAs($user)
        ->test('dashboard')
        ->call('confirmDelete', $url->id)
        ->assertSet('confirmingDeletion', $url->id)
        ->call('deleteUrl')
        ->assertSet('confirmingDeletion', null)
        ->assertSee('URL deleted successfully');

    expect(Url::whereKey($url->id)->exists())->toBeFalse()
        ->and(UrlClick::where('url_id', $url->id)->exists())->toBeFalse();
});

test('authenticated user cannot delete another users url', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $otherUrl = Url::factory()->for($otherUser)->create();

    Livewire::actingAs($user)
        ->test('dashboard')
        ->call('confirmDelete', $otherUrl->id)
        ->call('deleteUrl')
        ->assertSet('confirmingDeletion', null)
        ->assertSee('Unable to delete URL');

    expect(Url::whereKey($otherUrl->id)->exists())->toBeTrue();
});

test('authenticated user can show and close qr code for their url', function () {
    $user = User::factory()->create();
    $url = Url::factory()->for($user)->create([
        'short_code' => 'abc123',
    ]);

    UrlClick::factory()->count(2)->qrScan()->for($url)->create();

    Livewire::actingAs($user)
        ->test('dashboard')
        ->call('showQrCode', $url->id)
        ->assertSet('showingQrCode', $url->id)
        ->assertSee('QR Code')
        ->assertSee('2 QR scans tracked')
        ->assertSeeHtml('<svg')
        ->call('closeQrCode')
        ->assertSet('showingQrCode', null)
        ->assertSet('qrCodeSvg', '');
});

test('authenticated user cannot show qr code for another users url', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $otherUrl = Url::factory()->for($otherUser)->create();

    Livewire::actingAs($user)
        ->test('dashboard')
        ->call('showQrCode', $otherUrl->id)
        ->assertSet('showingQrCode', null)
        ->assertSet('qrCodeSvg', '')
        ->assertSee('Unable to generate QR code');
});

test('authenticated user can download qr code png for their url', function () {
    $user = User::factory()->create();
    $url = Url::factory()->for($user)->create([
        'short_code' => 'abc123',
    ]);

    Livewire::actingAs($user)
        ->test('dashboard')
        ->call('downloadQrCode', $url->id)
        ->assertFileDownloaded('qr-abc123.png');
});
