<?php

declare(strict_types=1);

namespace App\Modules\Site\Http\Controllers;

use App\Core\Contracts\PublicFeeds;
use App\Core\Settings\SettingsRepository;
use App\Http\Controllers\Controller;
use App\Modules\Site\Enums\OrganizationType;
use App\Modules\Site\Enums\QuoteNeed;
use App\Modules\Site\Http\Requests\StoreQuoteRequest;
use App\Modules\Site\Models\QuoteRequest;
use App\Modules\Site\Notifications\QuoteRequestAcknowledged;
use App\Modules\Site\Notifications\QuoteRequestReceived;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Demande de devis en 4 étapes (CRM-01). Préremplissage par la query envoyée
 * par le module Offres : ?formula=<slug>&items[]=<slug>&participants=N.
 */
class QuoteController extends Controller
{
    /** Heures proposées pour l'entretien de cadrage (GMT = heure de Ouagadougou). */
    private const SLOT_TIMES = ['08:00', '09:30', '11:00', '15:00', '16:30'];

    public function create(Request $request, PublicFeeds $feeds): Response
    {
        return Inertia::render('Public/Devis', [
            'prefill' => $this->prefill($request, $feeds),
            'organizationTypes' => OrganizationType::options(),
            'needs' => QuoteNeed::options(),
            'roles' => StoreQuoteRequest::ROLES,
            'slots' => $this->slots(),
            'steps' => StoreQuoteRequest::STEPS,
        ]);
    }

    public function store(StoreQuoteRequest $request, SettingsRepository $settings): RedirectResponse
    {
        $data = $request->validated();

        $quote = QuoteRequest::query()->create([
            ...collect($data)->except(['consent', 'meeting_at', 'sites'])->all(),
            'sites' => $data['sites'] ?? 1,
            'meeting_at' => CarbonImmutable::createFromFormat('Y-m-d H:i', $data['meeting_at'], 'Africa/Ouagadougou'),
            'consented_at' => now(),
        ]);

        $to = (string) $settings->get('email');
        if ($to !== '') {
            Notification::route('mail', $to)->notify(new QuoteRequestReceived($quote));
        }

        Notification::route('mail', $quote->contact_email)->notify(new QuoteRequestAcknowledged($quote));

        return redirect()->route('devis.confirmation')->with('quote_reference', $quote->ulid);
    }

    /** Page de confirmation, accessible une seule fois juste après l'envoi. */
    public function confirmation(Request $request): Response|RedirectResponse
    {
        $ulid = $request->session()->get('quote_reference');
        $quote = $ulid ? QuoteRequest::query()->where('ulid', $ulid)->first() : null;
        if (! $quote) {
            return redirect()->route('devis');
        }

        return Inertia::render('Public/DevisConfirmation', [
            'quote' => [
                'reference' => $quote->reference,
                'organization' => $quote->organization_name,
                'meeting_mode' => $quote->meeting_mode,
                'meeting_at' => $quote->meeting_at?->toIso8601String(),
                'email' => $quote->contact_email,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function prefill(Request $request, PublicFeeds $feeds): array
    {
        $isSlug = fn ($v) => is_string($v) && preg_match('/^[a-z0-9][a-z0-9-]{0,159}$/', $v) === 1;

        $formula = $request->query('formula');
        $formula = $isSlug($formula) ? $formula : null;
        $items = array_values(array_filter(array_slice((array) $request->query('items', []), 0, 20), $isSlug));
        $participants = filter_var($request->query('participants'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);

        // Libellé de la formule si le module Offres la publie dans ses flux.
        $formulaName = null;
        if ($formula) {
            try {
                foreach ($feeds->get('formulas.featured', 50) as $f) {
                    if (($f['slug'] ?? null) === $formula || str_ends_with((string) ($f['url'] ?? ''), '#formule-'.$formula)) {
                        $formulaName = $f['name'] ?? $f['title'] ?? null;
                    }
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        return [
            'formula_slug' => $formula,
            'formula_name' => $formulaName,
            'items' => $items,
            'participants' => $participants === false ? null : $participants,
            'needs' => $formula || $items ? [QuoteNeed::Formula->value] : [],
        ];
    }

    /**
     * Créneaux des 5 prochains jours ouvrés. Ce sont des souhaits : l'équipe
     * confirme le rendez-vous (l'agenda de disponibilités relève du module CRM, CRM-02).
     *
     * @return array<int, array{date: string, label: string, times: array<int, string>}>
     */
    private function slots(): array
    {
        $days = [];
        $day = CarbonImmutable::now('Africa/Ouagadougou')->addDay()->startOfDay();
        while (count($days) < 5) {
            if (! $day->isWeekend()) {
                $days[] = [
                    'date' => $day->format('Y-m-d'),
                    'label' => ucfirst($day->locale('fr')->translatedFormat('D j M')),
                    'times' => self::SLOT_TIMES,
                ];
            }
            $day = $day->addDay();
        }

        return $days;
    }
}
