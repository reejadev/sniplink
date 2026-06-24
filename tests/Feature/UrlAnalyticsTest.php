<?php

use App\Models\Url;
use App\Models\UrlClick;
use App\Models\User;
use Livewire\Livewire;

test('authenticated user can view analytics for their url', function () {
    $user = User::factory()->create();
    $url = Url::factory()->for($user)->create();

    UrlClick::factory()->count(3)->for($url)->create([
        'is_qr_scan' => false,
        'clicked_at' => now()->subHour(),
    ]);
    UrlClick::factory()->count(2)->for($url)->create([
        'is_qr_scan' => true,
        'clicked_at' => now(),
    ]);

    Livewire::actingAs($user)
        ->test('url-analytics', ['urlId' => $url->id])
        ->assertSet('urlId', $url->id)
        ->assertSet('totalClicks', 5)
        ->assertSet('regularClicks', 3)
        ->assertSet('qrScans', 2)
        ->assertSee('Total Clicks')
        ->assertSee('Regular Clicks')
        ->assertSee('QR Code Scans');
});

test('analytics recent clicks are ordered by newest first and limited', function () {
    $user = User::factory()->create();
    $url = Url::factory()->for($user)->create();

    $olderClick = UrlClick::factory()->for($url)->create([
        'clicked_at' => now()->subDays(2),
    ]);
    $newerClick = UrlClick::factory()->for($url)->create([
        'clicked_at' => now(),
    ]);

    Livewire::actingAs($user)
        ->test('url-analytics', ['urlId' => $url->id])
        ->assertSet('recentClicks.0.id', $newerClick->id)
        ->assertSet('recentClicks.1.id', $olderClick->id);
});

test('user cannot view another users url analytics', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $otherUrl = Url::factory()->for($otherUser)->create();

    Livewire::actingAs($user)
        ->test('url-analytics', ['urlId' => $otherUrl->id])
        ->assertForbidden();
});

test('guest is redirected from url analytics route', function () {
    $url = Url::factory()->create();

    $this->get(route('url.analytics', $url))
        ->assertRedirect(route('login'));
});

test('owner can delete url from analytics page', function () {
    $user = User::factory()->create();
    $url = Url::factory()->for($user)->create();

    UrlClick::factory()->count(2)->for($url)->create();

    Livewire::actingAs($user)
        ->test('url-analytics', ['urlId' => $url->id])
        ->call('deleteUrl')
        ->assertRedirect(route('dashboard'));

    expect(Url::whereKey($url->id)->exists())->toBeFalse()
        ->and(UrlClick::where('url_id', $url->id)->exists())->toBeFalse();
});

test('owner can generate and close qr code from analytics page', function () {
    $user = User::factory()->create();
    $url = Url::factory()->for($user)->create([
        'short_code' => 'abc123',
    ]);

    UrlClick::factory()->count(3)->qrScan()->for($url)->create();

    Livewire::actingAs($user)
        ->test('url-analytics', ['urlId' => $url->id])
        ->call('generateQrCode')
        ->assertSet('showQrCodeModal', true)
        ->assertSee('QR Code')
        ->assertSee('3 QR scans tracked')
        ->assertSeeHtml('<svg')
        ->call('closeQrModal')
        ->assertSet('showQrCodeModal', false)
        ->assertSet('qrCodeSvg', '');
});

test('owner can download qr code png from analytics page', function () {
    $user = User::factory()->create();
    $url = Url::factory()->for($user)->create([
        'short_code' => 'abc123',
    ]);

    Livewire::actingAs($user)
        ->test('url-analytics', ['urlId' => $url->id])
        ->call('downloadQrCode')
        ->assertFileDownloaded('qr-abc123.png');
});

test('qr download route requires authentication', function () {
    $url = Url::factory()->create();

    $this->get(route('url.qr.download', $url))
        ->assertRedirect(route('login'));
});

test('qr download route only allows the url owner', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $otherUrl = Url::factory()->for($otherUser)->create();

    $this->actingAs($user)
        ->get(route('url.qr.download', $otherUrl))
        ->assertForbidden();
});

test('qr download route returns png for the url owner', function () {
    $user = User::factory()->create();
    $url = Url::factory()->for($user)->create([
        'short_code' => 'abc123',
    ]);

    $this->actingAs($user)
        ->get(route('url.qr.download', $url))
        ->assertOk()
        ->assertHeader('content-type', 'image/png')
        ->assertDownload('qr-abc123.png');
});
