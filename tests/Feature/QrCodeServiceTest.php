<?php

use App\Models\Url;
use App\Services\QrCodeService;

test('qr code service generates svg for a tracking url', function () {
    $svg = app(QrCodeService::class)->generateQrCode('https://example.com/abc123?qr=1');

    expect($svg)
        ->toContain('<svg')
        ->toContain('</svg>');
});

test('qr code service builds secure qr tracking url for a url model', function () {
    $url = Url::factory()->create([
        'short_code' => 'abc123',
    ]);

    expect(app(QrCodeService::class)->getQrTrackingUrl($url))
        ->toBe('https://localhost/abc123?qr=1');
});

test('qr code service generates png for a url model', function () {
    $url = Url::factory()->create([
        'short_code' => 'abc123',
    ]);

    $png = app(QrCodeService::class)->generatePngQrCodeForUrl($url);

    expect(substr($png, 0, 8))->toBe("\x89PNG\r\n\x1a\n");
});
