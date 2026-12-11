<?php

declare(strict_types=1);

namespace App\Modules\Offres\Http\Controllers\Admin;

use App\Modules\Offres\Enums\DiscountScope;
use App\Modules\Offres\Http\Requests\DiscountRuleRequest;
use App\Modules\Offres\Models\DiscountRule;
use App\Modules\Offres\Models\Formula;
use App\Modules\Offres\Models\Sector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Règles de remise automatique (CPN-05). */
class DiscountRuleController
{
    public function store(DiscountRuleRequest $request): RedirectResponse
    {
        $rule = new DiscountRule($this->payload($request->validated()));
        $rule->save();
        activity('offres')->causedBy($request->user())->performedOn($rule)->log('discount.created');

        return to_route('admin.offers.discounts')->with('success', 'Règle de remise créée.');
    }

    public function update(DiscountRuleRequest $request, DiscountRule $discountRule): RedirectResponse
    {
        $discountRule->update($this->payload($request->validated()));
        activity('offres')->causedBy($request->user())->performedOn($discountRule)->log('discount.updated');

        return to_route('admin.offers.discounts')->with('success', 'Règle de remise enregistrée.');
    }

    public function destroy(Request $request, DiscountRule $discountRule): RedirectResponse
    {
        $discountRule->delete();
        activity('offres')->causedBy($request->user())->withProperties(['name' => $discountRule->name])->log('discount.deleted');

        return to_route('admin.offers.discounts')->with('success', 'Règle de remise supprimée.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payload(array $data): array
    {
        $scope = DiscountScope::from($data['scope']);

        return [
            'name' => $data['name'],
            'scope' => $scope->value,
            'offer_sector_id' => $scope === DiscountScope::Sector ? Sector::query()->where('ulid', $data['sector'])->value('id') : null,
            'offer_formula_id' => $scope === DiscountScope::Formula ? Formula::query()->where('ulid', $data['formula'])->value('id') : null,
            'type' => $data['type'],
            'threshold' => $data['threshold'],
            'percent' => $data['percent'],
            'is_active' => (bool) ($data['is_active'] ?? false),
        ];
    }
}
