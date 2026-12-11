<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/** QR codes d'inscription pour les affiches (COH-10), en PNG ou SVG. */
class QrCodeRenderer
{
    public function render(string $data, string $format): string
    {
        $options = new QROptions([
            'outputInterface' => $format === 'png' ? QRGdImagePNG::class : QRMarkupSVG::class,
            'outputBase64' => false,
            'eccLevel' => EccLevel::M,
            'scale' => 12,
            'addQuietzone' => true,
            'svgAddXmlHeader' => true,
        ]);

        return (new QRCode($options))->render($data);
    }

    public function mime(string $format): string
    {
        return $format === 'png' ? 'image/png' : 'image/svg+xml';
    }
}
