<?php

namespace App\Http\Controllers;

use App\Models\Url;
use App\Models\UrlClick;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RedirectController extends Controller
{
    public function redirect(string $shortCode, Request $request): RedirectResponse
    {
        try {
            $url = Url::where('short_code', $shortCode)->first();

            if (! $url) {
                abort(404);
            }

            $isQrScan = $request->query('qr') === '1';

            UrlClick::create([
                'url_id' => $url->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'is_qr_scan' => $isQrScan,
                'clicked_at' => now(),
            ]);

            return redirect()->away($url->original_url, 301);
        } catch (\Exception $e) {
            if ($e->getCode() === 404 || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Redirect failed for short code: '.$shortCode, [
                'exception' => $e->getMessage(),
            ]);

            abort(500, 'An error occurred while processing your request.');
        }
    }
}
