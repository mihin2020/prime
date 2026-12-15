<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Core\Settings\SettingsRepository;
use App\Models\User;
use App\Modules\Crm\Enums\OpportunityStatus;
use App\Modules\Crm\Enums\QuoteStatus;
use App\Modules\Crm\Models\Opportunity;
use App\Modules\Crm\Models\Organization;
use App\Modules\Crm\Models\Quote;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Création, chiffrage et numérotation des devis (CRM-05, CRM-06). */
class QuoteService
{
    /** Taxe paramétrable (points de base, 1800 = 18 %), réglage `crm.tax_rate_bp`. */
    public function defaultTaxRateBp(): int
    {
        return max(0, (int) app(SettingsRepository::class)->get('crm.tax_rate_bp', 0));
    }

    public function validityDays(): int
    {
        return max(1, (int) app(SettingsRepository::class)->get('crm.quote_validity_days', 30));
    }

    /** Numéro continu DEV-AAAA-NNNN, attribué sous verrou de ligne. */
    public function nextNumber(?int $year = null): string
    {
        $year ??= (int) now()->format('Y');

        return DB::transaction(function () use ($year): string {
            $key = 'quote.'.$year;
            DB::table('crm_counters')->insertOrIgnore(['key' => $key, 'value' => 0]);
            $row = DB::table('crm_counters')->where('key', $key)->lockForUpdate()->first();
            $next = (int) $row->value + 1;
            DB::table('crm_counters')->where('key', $key)->update(['value' => $next]);

            return sprintf('DEV-%d-%04d', $year, $next);
        });
    }

    /**
     * @param  array<string, mixed>  $data  title, valid_until, terms, tax_rate_bp, lines[]
     */
    public function create(Organization $organization, ?Opportunity $opportunity, array $data, ?User $by = null): Quote
    {
        return DB::transaction(function () use ($organization, $opportunity, $data, $by): Quote {
            $quote = Quote::query()->create([
                'number' => $this->nextNumber(),
                'token' => Str::random(48),
                'organization_id' => $organization->id,
                'opportunity_id' => $opportunity?->id,
                'title' => $data['title'],
                'status' => QuoteStatus::Draft,
                'tax_rate_bp' => $data['tax_rate_bp'] ?? $this->defaultTaxRateBp(),
                'valid_until' => $data['valid_until'] ?? now()->addDays($this->validityDays())->toDateString(),
                'terms' => $data['terms'] ?? null,
                'created_by' => $by?->id,
            ]);
            $this->syncLines($quote, $data['lines'] ?? []);

            return $quote;
        });
    }

    /** Remplace les lignes et recalcule les totaux. @param array<int, array<string, mixed>> $lines */
    public function syncLines(Quote $quote, array $lines): Quote
    {
        $quote->lines()->delete();
        $subtotal = 0;
        foreach (array_values($lines) as $i => $line) {
            $qty = max(1, (int) ($line['quantity'] ?? 1));
            $unit = max(0, (int) ($line['unit_price'] ?? 0));
            $discount = min(100, max(0, (int) ($line['discount_percent'] ?? 0)));
            $total = intdiv($qty * $unit * (100 - $discount), 100);
            $quote->lines()->create([
                'position' => $i, 'description' => (string) $line['description'], 'quantity' => $qty,
                'unit_price' => $unit, 'discount_percent' => $discount, 'total' => $total,
            ]);
            $subtotal += $total;
        }
        $tax = intdiv($subtotal * (int) $quote->tax_rate_bp, 10000);
        $quote->forceFill(['subtotal_amount' => $subtotal, 'tax_amount' => $tax, 'total_amount' => $subtotal + $tax])->save();

        return $quote;
    }

    /**
     * Lignes pré-remplies depuis une formule du module Offres (lecture SQL gardée).
     *
     * @return array<int, array{description: string, quantity: int, unit_price: int, discount_percent: int}>
     */
    public function linesFromFormula(?string $slug, ?int $participants = null): array
    {
        if ($slug === null || $slug === '' || ! Schema::hasTable('offer_formulas')) {
            return [];
        }
        $f = DB::table('offer_formulas')->where('slug', $slug)->whereNull('deleted_at')->first();
        if ($f === null) {
            return [];
        }
        $perHead = $f->pricing_mode === 'per_participant';
        $qty = $perHead ? max(1, (int) $participants) : ($f->pricing_mode === 'per_day' ? max(1, (int) $f->billable_days) : 1);

        return [[
            'description' => (string) $f->name.($f->duration ? ' ('.$f->duration.')' : ''),
            'quantity' => $qty, 'unit_price' => (int) ($f->price ?? 0), 'discount_percent' => 0,
        ]];
    }

    /**
     * Lignes proposées à partir de la demande : formule choisie, modules choisis, sinon les besoins cochés.
     *
     * @return array<int, array{description: string, quantity: int, unit_price: int, discount_percent: int}>
     */
    public function suggestedLines(Opportunity $opportunity): array
    {
        $line = fn (string $label, int $qty = 1, int $price = 0): array => ['description' => $label, 'quantity' => $qty, 'unit_price' => $price, 'discount_percent' => 0];
        $lines = $this->linesFromFormula($opportunity->formula_slug, $opportunity->participants);
        $request = $opportunity->quote_request_id ? DB::table('quote_requests')->where('id', $opportunity->quote_request_id)->first() : null;
        $slugs = json_decode((string) ($request->items ?? '[]'), true) ?: [];
        if ($slugs !== [] && Schema::hasTable('offer_items')) {
            $items = DB::table('offer_items')->whereIn('slug', $slugs)->whereNull('deleted_at')->get()->keyBy('slug');
            foreach ($slugs as $slug) {
                $item = $items[$slug] ?? null;
                if ($item !== null) {
                    $qty = $item->unit === 'participant' ? max(1, (int) $opportunity->participants) : max(1, (int) $item->unit_quantity);
                    $lines[] = $line((string) $item->title, $qty, (int) ($item->base_price ?? 0));
                }
            }
        }
        $needs = ['certificate' => 'Inscription à un certificat', 'custom_training' => 'Formation sur mesure (intra)', 'support' => 'Accompagnement'];
        if ($lines === []) {
            foreach (json_decode((string) ($request->needs ?? '[]'), true) ?: [] as $need) {
                if (isset($needs[$need])) {
                    $lines[] = $line($needs[$need], $need === 'certificate' ? max(1, (int) $opportunity->participants) : 1);
                }
            }
        }

        return $lines ?: [$line('')];
    }

    /** Reporte l'avancement du devis sur la demande reçue par le site (écriture SQL : le module Site n'est pas importé). */
    public function syncRequest(Quote $quote, string $status): void
    {
        $id = $quote->loadMissing('opportunity')->opportunity?->quote_request_id;
        if ($id !== null) {
            DB::table('quote_requests')->where('id', $id)->update(['status' => $status, 'updated_at' => now()]);
        }
    }

    /** Marque comme expirés les devis envoyés dont la validité est dépassée. */
    public function expireOutdated(): int
    {
        return Quote::query()->where('status', QuoteStatus::Sent)->whereDate('valid_until', '<', now()->toDateString())
            ->update(['status' => QuoteStatus::Expired->value]);
    }

    public function markSent(Quote $quote): void
    {
        $quote->forceFill(['status' => QuoteStatus::Sent, 'sent_at' => now()])->save();
        $opp = $quote->loadMissing('opportunity')->opportunity;
        if ($opp !== null && ! in_array($opp->status, [OpportunityStatus::Won, OpportunityStatus::Lost], true)) {
            $opp->forceFill(['status' => OpportunityStatus::QuoteSent])->save();
            $this->syncRequest($quote, 'quote_sent');
        }
    }
}
