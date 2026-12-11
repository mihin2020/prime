<?php

declare(strict_types=1);

namespace App\Modules\Offres\Support;

use App\Modules\Offres\Enums\DiscountScope;
use App\Modules\Offres\Enums\FormulaItemKind;
use App\Modules\Offres\Enums\OfferUnit;
use App\Modules\Offres\Enums\PricingMode;
use App\Modules\Offres\Models\DiscountRule;
use App\Modules\Offres\Models\Formula;
use App\Modules\Offres\Models\FormulaItem;
use App\Modules\Offres\Models\OfferItem;
use Illuminate\Support\Collection;

/**
 * Calcul du prix d'une formule ou d'une sélection d'éléments (OFF-04, OFF-07, CPN-05).
 * Toujours exécuté côté serveur à partir des prix de l'administration :
 * aucun montant transmis par le client n'est pris en compte.
 *
 * Règles :
 *  - forfait / forfait + options : prix × établissements ;
 *  - par participant : prix × participants ;
 *  - par jour : prix × jours facturés × établissements ;
 *  - somme des éléments : somme des éléments inclus (prix de base × quantité × multiplicateur) ;
 *  - sur devis : aucune estimation chiffrée.
 * Le multiplicateur d'un élément est le nombre de participants si son unité est « participant »,
 * sinon le nombre d'établissements. Les options cochées s'ajoutent (sauf forfait simple et devis).
 * Remises automatiques : la règle active la plus avantageuse s'applique (pas de cumul).
 */
class FormulaPricing
{
    public const MAX_PARTICIPANTS = 1000;

    public const MAX_ESTABLISHMENTS = 100;

    /**
     * @param  array<int, string>  $selectedOptions  slugs des éléments en option cochés
     * @return array<string, mixed>
     */
    public function forFormula(Formula $formula, array $selectedOptions = [], int $participants = 1, int $establishments = 1): array
    {
        $formula->loadMissing(['formulaItems.item', 'sectors']);
        [$participants, $establishments] = $this->clamp($participants, $establishments);

        $lines = [];
        $mode = $formula->pricing_mode;

        if ($formula->isQuoteOnly()) {
            return $this->result($formula->slug, $mode, true, [], 0, null, $participants, $establishments, false);
        }

        $price = (int) $formula->price;
        switch ($mode) {
            case PricingMode::Flat:
            case PricingMode::FlatWithOptions:
                $lines[] = $this->line('base', 'Forfait « '.$formula->name.' »', $this->perEstablishment($establishments), $price * $establishments, 'base');
                break;
            case PricingMode::PerParticipant:
                $lines[] = $this->line('base', 'Formule « '.$formula->name.' »', $participants.' participant'.($participants > 1 ? 's' : '').' × '.PriceLabel::fcfa($price), $price * $participants, 'base');
                break;
            case PricingMode::PerDay:
                $days = max(1, (int) ($formula->billable_days ?? 1));
                $lines[] = $this->line('base', 'Formule « '.$formula->name.' »', $days.' jour'.($days > 1 ? 's' : '').' × '.PriceLabel::fcfa($price).$this->perEstablishmentSuffix($establishments), $price * $days * $establishments, 'base');
                break;
            case PricingMode::SumOfItems:
                foreach ($formula->formulaItems->filter(fn (FormulaItem $fi) => $fi->kind === FormulaItemKind::Included) as $fi) {
                    $lines[] = $this->itemLine($fi->item, $fi->item->base_price, $fi->quantity, $participants, $establishments, 'included');
                }
                break;
            default:
                break;
        }

        if ($mode->acceptsOptions()) {
            $selected = array_values(array_unique(array_map('strval', $selectedOptions)));
            foreach ($formula->formulaItems as $fi) {
                if ($fi->kind === FormulaItemKind::Option && in_array($fi->item->slug, $selected, true)) {
                    $lines[] = $this->itemLine($fi->item, $fi->unitPrice(), $fi->quantity, $participants, $establishments, 'option');
                }
            }
        }

        $subtotal = (int) array_sum(array_map(fn (array $l) => $l['amount'] ?? 0, $lines));
        $hasQuoteItems = collect($lines)->contains(fn (array $l) => $l['amount'] === null);
        $rules = $this->rulesFor($formula->id, $formula->sectors->pluck('id')->all());

        return $this->result($formula->slug, $mode, false, $lines, $subtotal, $this->bestDiscount($rules, $subtotal, $participants, $establishments), $participants, $establishments, $hasQuoteItems);
    }

    /**
     * Estimation « à la carte » d'éléments cochés du catalogue (sans formule).
     *
     * @param  Collection<int, OfferItem>  $items
     * @param  array<int, int>  $sectorIds  secteurs dont les règles de remise s'appliquent
     * @return array<string, mixed>
     */
    public function forItems(Collection $items, int $participants = 1, int $establishments = 1, array $sectorIds = []): array
    {
        [$participants, $establishments] = $this->clamp($participants, $establishments);
        $lines = $items->map(fn (OfferItem $item) => $this->itemLine($item, $item->isQuoteOnly() ? null : $item->base_price, 1, $participants, $establishments, 'item'))->values()->all();

        $subtotal = (int) array_sum(array_map(fn (array $l) => $l['amount'] ?? 0, $lines));
        $hasQuoteItems = collect($lines)->contains(fn (array $l) => $l['amount'] === null);

        return $this->result(null, null, false, $lines, $subtotal, $this->bestDiscount($this->rulesFor(null, $sectorIds), $subtotal, $participants, $establishments), $participants, $establishments, $hasQuoteItems);
    }

    /** @return array{0: int, 1: int} */
    private function clamp(int $participants, int $establishments): array
    {
        return [
            max(1, min(self::MAX_PARTICIPANTS, $participants)),
            max(1, min(self::MAX_ESTABLISHMENTS, $establishments)),
        ];
    }

    /** @return array<string, mixed> */
    private function itemLine(OfferItem $item, ?int $unitPrice, int $quantity, int $participants, int $establishments, string $kind): array
    {
        $quantity = max(1, $quantity);
        $perParticipant = $item->unit === OfferUnit::Participant;
        $multiplier = $perParticipant ? $participants : $establishments;

        if ($unitPrice === null) {
            return $this->line($item->slug, $item->title, 'Sur devis', null, $kind);
        }

        $detail = ($quantity > 1 ? $quantity.' × ' : '').PriceLabel::fcfa($unitPrice).$item->unitSuffix();
        if ($multiplier > 1) {
            $detail .= $perParticipant ? ' × '.$participants.' participants' : ' × '.$establishments.' établissements';
        }

        return $this->line($item->slug, $item->title, $detail, $unitPrice * $quantity * $multiplier, $kind);
    }

    /** @return array<string, mixed> */
    private function line(string $key, string $label, string $detail, ?int $amount, string $kind): array
    {
        return compact('key', 'label', 'detail', 'amount', 'kind');
    }

    private function perEstablishment(int $establishments): string
    {
        return $establishments > 1 ? $establishments.' établissements' : '1 établissement';
    }

    private function perEstablishmentSuffix(int $establishments): string
    {
        return $establishments > 1 ? ' × '.$establishments.' établissements' : '';
    }

    /**
     * @param  array<int, int>  $sectorIds
     * @return Collection<int, DiscountRule>
     */
    private function rulesFor(?int $formulaId, array $sectorIds): Collection
    {
        if ($formulaId === null && $sectorIds === []) {
            return collect();
        }

        return DiscountRule::query()
            ->where('is_active', true)
            ->where(function ($q) use ($formulaId, $sectorIds) {
                $q->where(fn ($s) => $s->where('scope', DiscountScope::Sector->value)->whereIn('offer_sector_id', $sectorIds ?: [0]));
                if ($formulaId !== null) {
                    $q->orWhere(fn ($f) => $f->where('scope', DiscountScope::Formula->value)->where('offer_formula_id', $formulaId));
                }
            })
            ->get();
    }

    /**
     * @param  Collection<int, DiscountRule>  $rules
     * @return array{label: string, percent: int, amount: int}|null
     */
    private function bestDiscount(Collection $rules, int $subtotal, int $participants, int $establishments): ?array
    {
        if ($subtotal <= 0) {
            return null;
        }
        $best = $rules->filter(fn (DiscountRule $r) => $r->matches($participants, $establishments))
            ->sortByDesc('percent')
            ->first();

        return $best ? [
            'label' => $best->describe(),
            'percent' => $best->percent,
            'amount' => intdiv($subtotal * $best->percent + 50, 100),
        ] : null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     * @param  array{label: string, percent: int, amount: int}|null  $discount
     * @return array<string, mixed>
     */
    private function result(?string $formula, ?PricingMode $mode, bool $isQuote, array $lines, int $subtotal, ?array $discount, int $participants, int $establishments, bool $hasQuoteItems): array
    {
        return [
            'formula' => $formula,
            'mode' => $mode?->value,
            'is_quote' => $isQuote,
            'lines' => $lines,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $subtotal - ($discount['amount'] ?? 0),
            'has_quote_items' => $hasQuoteItems,
            'participants' => $participants,
            'establishments' => $establishments,
            'currency' => 'XOF',
        ];
    }
}
