<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Crm\Enums\QuoteStatus;
use App\Modules\Crm\Http\Requests\QuoteRequest;
use App\Modules\Crm\Models\Opportunity;
use App\Modules\Crm\Models\Quote;
use App\Modules\Crm\Notifications\QuoteSent;
use App\Modules\Crm\Services\PipelineImporter;
use App\Modules\Crm\Services\QuotePdf;
use App\Modules\Crm\Services\QuoteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

/** Devis chiffrés (CRM-05, CRM-06). */
class QuoteController extends Controller
{
    public function __construct(private readonly QuoteService $quotes) {}

    public function index(Request $request): Response
    {
        $this->quotes->expireOutdated();
        $status = QuoteStatus::tryFrom((string) $request->query('statut', ''));

        return Inertia::render('Admin/Crm/Quotes', [
            'quotes' => Quote::query()->with('organization')->when($status, fn ($q) => $q->where('status', $status))
                ->latest()->paginate(20)->withQueryString()
                ->through(fn (Quote $q) => $this->row($q)),
            'statuses' => array_map(fn (QuoteStatus $s) => ['value' => $s->value, 'label' => $s->label()], QuoteStatus::cases()),
            'filters' => ['statut' => $status?->value],
        ]);
    }

    /** Ouvre le devis d'une demande reçue sur le site : brouillon existant, sinon nouveau devis prérempli. */
    public function prepare(string $request, PipelineImporter $importer): RedirectResponse
    {
        $id = DB::table('quote_requests')->where('ulid', $request)->value('id');
        abort_if($id === null, 404);
        $importer->import((int) $id);
        $opportunity = Opportunity::query()->where('quote_request_id', $id)->firstOrFail();
        $draft = Quote::query()->where('opportunity_id', $opportunity->id)->where('status', QuoteStatus::Draft)->latest('id')->first();

        return $draft ? to_route('admin.crm.quotes.edit', $draft) : to_route('admin.crm.quotes.create', $opportunity);
    }

    public function create(Opportunity $opportunity): Response
    {
        $opportunity->load('organization');

        return Inertia::render('Admin/Crm/QuoteForm', [
            'quote' => null,
            'opportunity' => ['id' => $opportunity->ulid, 'title' => $opportunity->title, 'organization' => $opportunity->organization->name, 'request_id' => $this->requestUlid($opportunity)],
            'defaults' => [
                'title' => 'Accompagnement '.$opportunity->organization->name,
                'valid_until' => now()->addDays($this->quotes->validityDays())->toDateString(),
                'tax_rate_bp' => $this->quotes->defaultTaxRateBp(),
                'terms' => "Paiement : 50 % à la commande, solde à la livraison.\nDevis valable pendant sa durée de validité.",
                'lines' => $this->quotes->suggestedLines($opportunity),
            ],
        ]);
    }

    public function store(QuoteRequest $request, Opportunity $opportunity): RedirectResponse
    {
        $opportunity->loadMissing('organization');
        $quote = $this->quotes->create($opportunity->organization, $opportunity, $request->validated(), $request->user());

        return to_route('admin.crm.quotes.show', $quote)->with('success', 'Devis '.$quote->number.' créé.');
    }

    public function show(Quote $quote): Response
    {
        $quote->load(['lines', 'organization', 'opportunity']);

        return Inertia::render('Admin/Crm/QuoteShow', [
            'quote' => $this->row($quote) + [
                'title' => $quote->title, 'valid_until' => $quote->valid_until->toDateString(), 'terms' => $quote->terms,
                'subtotal' => $quote->subtotal_amount, 'tax' => $quote->tax_amount, 'tax_rate_bp' => $quote->tax_rate_bp,
                'sent_at' => $quote->sent_at?->toIso8601String(), 'decided_at' => $quote->decided_at?->toIso8601String(),
                'decided_by' => $quote->decided_by_name, 'decided_ip' => $quote->decided_ip, 'refusal_reason' => $quote->refusal_reason,
                'public_url' => $quote->status === QuoteStatus::Draft ? null : $quote->publicUrl(),
                'request_id' => $this->requestUlid($quote->opportunity),
                'lines' => $quote->lines->map(fn ($l) => ['description' => $l->description, 'quantity' => $l->quantity, 'unit_price' => $l->unit_price, 'discount_percent' => $l->discount_percent, 'total' => $l->total])->all(),
            ],
            'recipient' => $quote->organization->contacts()->orderByDesc('is_primary')->value('email') ?? $quote->organization->email,
        ]);
    }

    public function edit(Quote $quote): Response
    {
        abort_unless($quote->status === QuoteStatus::Draft, 403, 'Seul un brouillon est modifiable.');
        $quote->load(['lines', 'organization', 'opportunity']);

        return Inertia::render('Admin/Crm/QuoteForm', [
            'quote' => ['id' => $quote->ulid, 'number' => $quote->number],
            'opportunity' => ['id' => $quote->opportunity?->ulid, 'title' => $quote->opportunity?->title, 'organization' => $quote->organization->name, 'request_id' => $this->requestUlid($quote->opportunity)],
            'defaults' => [
                'title' => $quote->title, 'valid_until' => $quote->valid_until->toDateString(), 'tax_rate_bp' => $quote->tax_rate_bp, 'terms' => $quote->terms,
                'lines' => $quote->lines->map(fn ($l) => ['description' => $l->description, 'quantity' => $l->quantity, 'unit_price' => $l->unit_price, 'discount_percent' => $l->discount_percent])->all(),
            ],
        ]);
    }

    public function update(QuoteRequest $request, Quote $quote): RedirectResponse
    {
        abort_unless($quote->status === QuoteStatus::Draft, 403, 'Seul un brouillon est modifiable.');
        $data = $request->validated();
        $quote->fill(collect($data)->only(['title', 'valid_until', 'tax_rate_bp', 'terms'])->all())->save();
        $this->quotes->syncLines($quote, $data['lines']);

        return to_route('admin.crm.quotes.show', $quote)->with('success', 'Devis mis à jour.');
    }

    public function send(Request $request, Quote $quote): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);
        abort_unless(in_array($quote->status, [QuoteStatus::Draft, QuoteStatus::Sent], true), 403);
        if ($quote->lines()->count() === 0) {
            return back()->withErrors(['email' => 'Le devis ne contient aucune ligne.']);
        }
        if ($quote->total_amount <= 0) {
            return back()->withErrors(['email' => 'Le total est à 0 FCFA : renseignez les prix avant l’envoi.']);
        }
        $this->quotes->markSent($quote);
        Notification::route('mail', $data['email'])->notify(new QuoteSent($quote));

        return back()->with('success', 'Devis envoyé à '.$data['email'].'.');
    }

    public function pdf(Quote $quote, QuotePdf $pdf): HttpResponse
    {
        return response($pdf->render($quote), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$quote->number.'.pdf"',
        ]);
    }

    private function requestUlid(?Opportunity $opportunity): ?string
    {
        return $opportunity?->quote_request_id ? DB::table('quote_requests')->where('id', $opportunity->quote_request_id)->value('ulid') : null;
    }

    /** @return array<string, mixed> */
    private function row(Quote $q): array
    {
        return [
            'id' => $q->ulid, 'number' => $q->number, 'organization' => $q->organization->name,
            'status' => $q->status->value, 'status_label' => $q->status->label(), 'tone' => $q->status->tone(),
            'total' => $q->total_amount, 'valid_until' => $q->valid_until->toDateString(),
        ];
    }
}
