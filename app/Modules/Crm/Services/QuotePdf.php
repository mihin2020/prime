<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Core\Settings\Branding;
use App\Modules\Crm\Models\Quote;
use Barryvdh\DomPDF\Facade\Pdf;

/** Devis au format PDF aux couleurs de la marque (navy #0A325D, or #C19537). */
class QuotePdf
{
    public function render(Quote $quote): string
    {
        $quote->loadMissing('lines', 'organization');

        return Pdf::loadView('pdf.crm.quote', ['quote' => $quote, 'logo' => app(Branding::class)->logoDataUri()])->setPaper('a4')->output();
    }
}
