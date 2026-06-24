<?php

namespace App\Services;

use App\Models\Url;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use SimpleSoftwareIO\QrCode\Generator;

class QrCodeService
{
    public function generateQrCode(string $url, int $size = 300): string
    {
        return (string) app(Generator::class)
            ->format('svg')
            ->size($size)
            ->margin(2)
            ->errorCorrection('H')
            ->generate($url);
    }

    public function generateQrCodeForUrl(Url $url, int $size = 300): string
    {
        return $this->generateQrCode($this->getQrTrackingUrl($url), $size);
    }

    public function generatePngQrCodeForUrl(Url $url, int $size = 300): string
    {
        return $this->generatePngQrCode($this->getQrTrackingUrl($url), $size);
    }

    public function generatePngQrCode(string $url, int $size = 300): string
    {
        $matrix = Encoder::encode($url, ErrorCorrectionLevel::H())->getMatrix();
        $margin = 2;
        $moduleCount = $matrix->getWidth();
        $totalModules = $moduleCount + ($margin * 2);
        $scale = $size / $totalModules;

        $image = imagecreatetruecolor($size, $size);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);

        imagefill($image, 0, 0, $white);

        for ($y = 0; $y < $moduleCount; $y++) {
            for ($x = 0; $x < $moduleCount; $x++) {
                if ($matrix->get($x, $y) !== 1) {
                    continue;
                }

                imagefilledrectangle(
                    $image,
                    (int) floor(($x + $margin) * $scale),
                    (int) floor(($y + $margin) * $scale),
                    (int) ceil(($x + $margin + 1) * $scale) - 1,
                    (int) ceil(($y + $margin + 1) * $scale) - 1,
                    $black
                );
            }
        }

        ob_start();
        imagepng($image);
        imagedestroy($image);

        return (string) ob_get_clean();
    }

    public function getQrTrackingUrl(Url $url): string
    {
        return secure_url($url->short_code).'?qr=1';
    }
}
