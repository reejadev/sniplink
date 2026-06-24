<?php

namespace App\Http\Controllers;

use App\Models\Url;
use App\Services\QrCodeService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QrCodeDownloadController extends Controller
{
    public function __invoke(int $urlId, Request $request, QrCodeService $qrCodeService): StreamedResponse
    {
        $url = Url::query()->findOrFail($urlId);

        abort_unless($url->user_id === $request->user()->id, 403);

        return response()->streamDownload(
            fn () => print($qrCodeService->generatePngQrCodeForUrl($url)),
            "qr-{$url->short_code}.png",
            ['Content-Type' => 'image/png']
        );
    }
}
