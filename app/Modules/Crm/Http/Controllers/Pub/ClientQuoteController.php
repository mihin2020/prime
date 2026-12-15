<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers\Pub;

use App\Http\Controllers\Controller;
use App\Modules\Crm\Enums\QuoteStatus;
use App\Modules\Crm\Models\Quote;
use App\Modules\Crm\Services\QuoteDecisionService;
use App\Modules\Crm\Services\QuotePdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Consultation publique d'un devis, acceptation et refus (CRM-06). */
class ClientQuoteController extends Controller
{
    public function show(string $token): Response
    {
        $quote = $this->find($token);
        $quote->load('lines', 'organization');
        $expired = $quote->status === QuoteStatus::Expired || ($quote->status === QuoteStatus::Sent && $quote->isExpired());

        return Inertia::render('Public/DevisClient/Show', [
            'token' => $token,
            'quote' => [
                'number' => $quote->number, 'title' => $quote->title, 'organization' => $quote->organization->name,
                'status' => $expired ? 'expired' : $quote->status->value, 'status_label' => $expired ? QuoteStatus::Expired->label() : $quote->status->label(),
                'valid_until' => $quote->valid_until->toDateString(), 'terms' => $quote->terms,
                'subtotal' => $quote->subtotal_amount, 'tax_rate_bp' => $quote->tax_rate_bp, 'tax' => $quote->tax_amount, 'total' => $quote->total_amount,
                'decided_at' => $quote->decided_at?->toIso8601String(), 'decided_by' => $quote->decided_by_name,
                'lines' => $quote->lines->map(fn ($l) => [
                    'description' => $l->description, 'quantity' => $l->quantity, 'unit_price' => $l->unit_price,
                    'discount_percent' => $l->discount_percent, 'total' => $l->total,
                ])->all(),
            ],
            'decidable' => $quote->status === QuoteStatus::Sent && ! $expired,
        ]);
    }

    public function pdf(string $token, QuotePdf $pdf): HttpResponse
    {
        $quote = $this->find($token);

        return response($pdf->render($quote), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$quote->number.'.pdf"',
        ]);
    }

    public function accept(Request $request, string $token, QuoteDecisionService $decisions): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'consent' => ['accepted'],
        ], ['consent.accepted' => 'Vous devez confirmer votre accord pour accepter le devis.']);
        $ok = $decisions->accept($this->find($token), $data['name'], $request->ip());

        return back()->with($ok ? 'success' : 'error', $ok ? 'Merci, votre acceptation est enregistrée. Notre équipe vous contacte pour la suite.' : 'Ce devis ne peut plus être accepté.');
    }

    public function refuse(Request $request, string $token, QuoteDecisionService $decisions): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:1000']], ['reason.required' => 'Indiquez le motif du refus.']);
        $ok = $decisions->refuse($this->find($token), $data['reason'], $request->ip());

        return back()->with($ok ? 'success' : 'error', $ok ? 'Votre refus est enregistré. Merci de votre retour.' : 'Ce devis ne peut plus être refusé.');
    }

    /** Un jeton inconnu, brouillon inclus, renvoie toujours 404 (non énumérable). */
    private function find(string $token): Quote
    {
        return Quote::query()->where('token', $token)->where('status', '!=', QuoteStatus::Draft->value)->firstOrFail();
    }
}
