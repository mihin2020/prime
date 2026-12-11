<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Site\Enums\QuoteNeed;
use App\Modules\Site\Enums\QuoteStatus;
use App\Modules\Site\Http\Requests\Admin\UpdateQuoteStatusRequest;
use App\Modules\Site\Models\QuoteRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Demandes de devis reçues par le site (CRM-01). */
class QuoteRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $status = QuoteStatus::tryFrom((string) $request->query('status', ''));

        return Inertia::render('Admin/Site/Quotes/Index', [
            'quotes' => QuoteRequest::query()
                ->when($status, fn ($q) => $q->where('status', $status))
                ->latest()->paginate(20)->withQueryString()
                ->through(fn (QuoteRequest $q) => [
                    'id' => $q->ulid, 'reference' => $q->reference, 'organization' => $q->organization_name,
                    'type' => $q->organization_type->label(), 'participants' => $q->participants,
                    'contact' => $q->contact_name, 'status' => $q->status->value, 'status_label' => $q->status->label(),
                    'meeting_at' => $q->meeting_at?->toIso8601String(), 'created_at' => $q->created_at?->toIso8601String(),
                ]),
            'statuses' => self::statuses(),
            'filters' => ['status' => $status?->value],
        ]);
    }

    public function show(QuoteRequest $quote): Response
    {
        return Inertia::render('Admin/Site/Quotes/Show', [
            'quote' => [
                'id' => $quote->ulid,
                'reference' => $quote->reference,
                'status' => $quote->status->value,
                'status_label' => $quote->status->label(),
                'organization_name' => $quote->organization_name,
                'organization_type' => $quote->organization_type->label(),
                'location' => $quote->location,
                'participants' => $quote->participants,
                'sites' => $quote->sites,
                'needs' => array_map(fn ($n) => QuoteNeed::tryFrom($n)?->label() ?? $n, $quote->needs ?? []),
                'formula_slug' => $quote->formula_slug,
                'items' => $quote->items ?? [],
                'objectives' => $quote->objectives,
                'calendar_constraints' => $quote->calendar_constraints,
                'contact_name' => $quote->contact_name,
                'contact_role' => $quote->contact_role,
                'contact_phone' => $quote->contact_phone,
                'contact_email' => $quote->contact_email,
                'meeting_mode' => $quote->meeting_mode,
                'meeting_at' => $quote->meeting_at?->toIso8601String(),
                'internal_notes' => $quote->internal_notes,
                'source' => $quote->source,
                'created_at' => $quote->created_at?->toIso8601String(),
            ],
            'statuses' => self::statuses(),
        ]);
    }

    public function update(UpdateQuoteStatusRequest $request, QuoteRequest $quote): RedirectResponse
    {
        $data = $request->validated();
        $quote->forceFill(['status' => QuoteStatus::from($data['status']), 'internal_notes' => $data['internal_notes'] ?? null])->save();

        return back()->with('success', 'Demande mise à jour.');
    }

    /** @return array<int, array{value: string, label: string}> */
    private static function statuses(): array
    {
        return array_map(fn (QuoteStatus $s) => ['value' => $s->value, 'label' => $s->label()], QuoteStatus::cases());
    }
}
