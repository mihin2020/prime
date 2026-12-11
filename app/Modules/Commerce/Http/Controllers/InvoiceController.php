<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Commerce\Models\Invoice;
use App\Modules\Commerce\Services\InvoiceService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Téléchargement d'une facture par son titulaire uniquement (INV-04). */
class InvoiceController extends Controller
{
    public function download(Request $request, Invoice $invoice, InvoiceService $invoices): Response
    {
        abort_unless($invoice->user_id === $request->user()->id, 404);

        return self::pdf($invoice, $invoices);
    }

    public static function pdf(Invoice $invoice, InvoiceService $invoices): Response
    {
        return response($invoices->contents($invoice), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$invoice->fileName().'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
