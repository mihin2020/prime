<?php

declare(strict_types=1);

namespace App\Modules\Offres\Actions;

use App\Models\User;
use App\Modules\Offres\Models\Formula;
use App\Modules\Offres\Models\FormulaItem;
use App\Modules\Offres\Models\FormulaVersion;

/**
 * Enregistre un instantané de la formule (composition et prix) après chaque modification (OFF-09).
 * Aucune version n'est créée si rien n'a changé depuis la précédente.
 */
class RecordFormulaVersion
{
    public function handle(Formula $formula, ?User $author = null): ?FormulaVersion
    {
        $formula->load(['formulaItems.item', 'sectors']);
        $snapshot = $this->snapshot($formula);
        $checksum = hash('sha256', (string) json_encode($snapshot));

        $last = FormulaVersion::query()->where('offer_formula_id', $formula->id)->orderByDesc('version')->first();
        if ($last !== null && $last->checksum === $checksum) {
            return null;
        }

        $version = new FormulaVersion([
            'version' => ($last->version ?? 0) + 1,
            'snapshot' => $snapshot,
            'checksum' => $checksum,
            'created_by' => $author?->id,
        ]);
        $version->formula()->associate($formula);
        $version->save();

        return $version;
    }

    /** @return array<string, mixed> */
    public function snapshot(Formula $formula): array
    {
        return [
            'formula' => [
                'ulid' => $formula->ulid,
                'name' => $formula->name,
                'slug' => $formula->slug,
                'audience' => $formula->audience,
                'duration' => $formula->duration,
                'pricing_mode' => $formula->pricing_mode->value,
                'price' => $formula->price,
                'billable_days' => $formula->billable_days,
                'price_display' => $formula->price_display->value,
                'currency' => 'XOF',
                'installments' => array_values($formula->installments ?? []),
                'installments_note' => $formula->installments_note,
                'conditions' => $formula->conditions,
                'status' => $formula->status->value,
            ],
            'sectors' => $formula->sectors->sortBy('id')->pluck('slug')->values()->all(),
            'items' => $formula->formulaItems->map(fn (FormulaItem $fi) => [
                'item_ulid' => $fi->item->ulid,
                'slug' => $fi->item->slug,
                'title' => $fi->item->title,
                'type' => $fi->item->type->value,
                'unit' => $fi->item->unit->value,
                'kind' => $fi->kind->value,
                'quantity' => $fi->quantity,
                'base_price' => $fi->item->base_price,
                'option_price' => $fi->option_price,
                'position' => $fi->position,
            ])->values()->all(),
        ];
    }
}
