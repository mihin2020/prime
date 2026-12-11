<?php

declare(strict_types=1);

namespace App\Modules\Offres\Http\Controllers\Admin;

use App\Modules\Offres\Enums\DiscountScope;
use App\Modules\Offres\Enums\DiscountType;
use App\Modules\Offres\Enums\InstallmentPlan;
use App\Modules\Offres\Enums\OfferItemType;
use App\Modules\Offres\Enums\OfferUnit;
use App\Modules\Offres\Enums\PriceDisplay;
use App\Modules\Offres\Enums\PricingMode;
use App\Modules\Offres\Models\DiscountRule;
use App\Modules\Offres\Models\Formula;
use App\Modules\Offres\Models\FormulaItem;
use App\Modules\Offres\Models\FormulaVersion;
use App\Modules\Offres\Models\OfferItem;
use App\Modules\Offres\Models\Sector;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Écrans d'administration des offres (maquette AdminOffres, OFF-10) :
 * secteurs à gauche, formules et composition à droite ; catalogue ; remises.
 */
class OffersDashboardController
{
    public function index(Request $request): Response
    {
        $sectors = Sector::query()->ordered()->withCount('formulas')->get();
        $selected = $sectors->firstWhere('ulid', $request->query('secteur')) ?? $sectors->first();

        $formulas = $selected
            ? $selected->formulas()->ordered()->withCount('formulaItems')->with('formulaItems.item')->get()
            : collect();

        $editing = null;
        $formulaUlid = $request->query('formule');
        if (is_string($formulaUlid) && $formulaUlid !== '') {
            $editing = Formula::query()->where('ulid', $formulaUlid)
                ->with(['formulaItems.item', 'sectors', 'versions' => fn ($q) => $q->with('author:id,name')->limit(8)])
                ->first();
        }

        return Inertia::render('Admin/Offres/Index', [
            'sectors' => $sectors->map(fn (Sector $s) => [
                'ulid' => $s->ulid,
                'name' => $s->name,
                'slug' => $s->slug,
                'description' => $s->description,
                'icon' => $s->icon,
                'image' => $s->image,
                'status' => $s->status->value,
                'seo_title' => $s->seo_title,
                'seo_description' => $s->seo_description,
                'formulas_count' => (int) $s->formulas_count,
                'url' => route('secteurs.show', $s->slug),
            ])->values(),
            'selectedSector' => $selected?->ulid,
            'formulas' => $formulas->map(fn (Formula $f) => [
                'ulid' => $f->ulid,
                'name' => $f->name,
                'items_count' => (int) $f->formula_items_count,
                'pricing_mode_label' => $f->pricing_mode->label(),
                'price_label' => $f->priceLabel(),
                'status' => $f->status->value,
                'is_featured' => $f->is_featured,
            ])->values(),
            'formula' => $editing ? $this->formulaForm($editing) : null,
            'catalogue' => OfferItem::query()->ordered()->get()->map(fn (OfferItem $i) => [
                'ulid' => $i->ulid,
                'title' => $i->title,
                'type_label' => $i->type->label(),
                'price_label' => $i->priceLabel(),
            ])->values(),
            'options' => $this->options(),
            'publicUrl' => Route::has('offres.index') ? route('offres.index') : null,
        ]);
    }

    public function catalogue(Request $request): Response
    {
        $items = OfferItem::query()->ordered()->with('sectors:id,ulid,name')->withCount('formulaItems')->get();
        $editing = $items->firstWhere('ulid', $request->query('element'));

        return Inertia::render('Admin/Offres/Catalogue', [
            'items' => $items->map(fn (OfferItem $i) => [
                'ulid' => $i->ulid,
                'title' => $i->title,
                'slug' => $i->slug,
                'type_label' => $i->type->label(),
                'price_label' => $i->priceLabel(),
                'status' => $i->status->value,
                'is_featured' => $i->is_featured,
                'sector_names' => $i->sectors->pluck('name')->values(),
                'formulas_count' => (int) $i->formula_items_count,
                'url' => route('services.show', $i->slug),
            ])->values(),
            'item' => $editing ? [
                'ulid' => $editing->ulid,
                'type' => $editing->type->value,
                'title' => $editing->title,
                'slug' => $editing->slug,
                'summary' => $editing->summary,
                'description' => $editing->description,
                'objective' => $editing->objective,
                'contents' => array_values($editing->contents ?? []),
                'steps' => array_values($editing->steps ?? []),
                'format' => $editing->format,
                'deliverable' => $editing->deliverable,
                'audience' => $editing->audience,
                'unit' => $editing->unit->value,
                'unit_quantity' => $editing->unit_quantity,
                'base_price' => $editing->base_price,
                'price_display' => $editing->price_display->value,
                'faq' => array_values($editing->faq ?? []),
                'is_featured' => $editing->is_featured,
                'status' => $editing->status->value,
                'sectors' => $editing->sectors->pluck('ulid')->values(),
            ] : null,
            'sectors' => Sector::query()->ordered()->get(['ulid', 'name'])->map(fn (Sector $s) => ['ulid' => $s->ulid, 'name' => $s->name])->values(),
            'options' => $this->options(),
        ]);
    }

    public function discounts(): Response
    {
        $rules = DiscountRule::query()->with(['sector:id,ulid,name', 'formula:id,ulid,name'])->orderBy('name')->get();

        return Inertia::render('Admin/Offres/Remises', [
            'rules' => $rules->map(fn (DiscountRule $r) => [
                'ulid' => $r->ulid,
                'name' => $r->name,
                'scope' => $r->scope->value,
                'scope_label' => $r->scope->label(),
                'target' => $r->scope === DiscountScope::Sector ? $r->sector?->name : $r->formula?->name,
                'sector' => $r->sector?->ulid,
                'formula' => $r->formula?->ulid,
                'type' => $r->type->value,
                'threshold' => $r->threshold,
                'percent' => $r->percent,
                'is_active' => $r->is_active,
                'description' => $r->describe(),
            ])->values(),
            'sectors' => Sector::query()->ordered()->get(['ulid', 'name'])->map(fn (Sector $s) => ['ulid' => $s->ulid, 'name' => $s->name])->values(),
            'formulas' => Formula::query()->ordered()->get(['ulid', 'name'])->map(fn (Formula $f) => ['ulid' => $f->ulid, 'name' => $f->name])->values(),
            'options' => $this->options(),
        ]);
    }

    /** @return array<string, mixed> */
    private function formulaForm(Formula $f): array
    {
        return [
            'ulid' => $f->ulid,
            'name' => $f->name,
            'slug' => $f->slug,
            'audience' => $f->audience,
            'duration' => $f->duration,
            'description' => $f->description,
            'badge' => $f->badge,
            'pricing_mode' => $f->pricing_mode->value,
            'price' => $f->price,
            'billable_days' => $f->billable_days,
            'price_display' => $f->price_display->value,
            'show_details' => $f->show_details,
            'installments' => array_values($f->installments ?? []),
            'installments_note' => $f->installments_note,
            'conditions' => $f->conditions,
            'status' => $f->status->value,
            'is_featured' => $f->is_featured,
            'sectors' => $f->sectors->pluck('ulid')->values(),
            'price_label' => $f->priceLabel(),
            'purchasable' => $f->isPurchasable(),
            'items' => $f->formulaItems->map(fn (FormulaItem $fi) => [
                'ulid' => $fi->ulid,
                'item_ulid' => $fi->item->ulid,
                'title' => $fi->item->title,
                'type_label' => $fi->item->type->label(),
                'base_price_label' => $fi->item->priceLabel(),
                'kind' => $fi->kind->value,
                'option_price' => $fi->option_price,
                'quantity' => $fi->quantity,
            ])->values(),
            'versions' => $f->versions->map(fn (FormulaVersion $v) => [
                'version' => $v->version,
                'created_at' => $v->created_at?->toIso8601String(),
                'author' => $v->author?->name,
                'items_count' => count($v->snapshot['items'] ?? []),
                'price' => $v->snapshot['formula']['price'] ?? null,
            ])->values(),
        ];
    }

    /** @return array<string, mixed> */
    private function options(): array
    {
        return [
            'types' => OfferItemType::options(),
            'units' => OfferUnit::options(),
            'displays' => PriceDisplay::options(),
            'modes' => PricingMode::options(),
            'installments' => InstallmentPlan::options(),
            'discountTypes' => DiscountType::options(),
        ];
    }
}
