<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Http\Requests;

use App\Core\Contracts\PurchasableResolver;
use App\Modules\Commerce\Enums\CouponScope;
use App\Modules\Commerce\Enums\CouponType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Création et modification d'un coupon (CPN-01 à 03). */
class CouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['code' => mb_strtoupper(trim((string) $this->input('code')))]);
    }

    public function rules(): array
    {
        $coupon = $this->route('coupon');

        return [
            'code' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($coupon?->id)],
            'description' => ['nullable', 'string', 'max:190'],
            'scope' => ['required', Rule::enum(CouponScope::class)],
            'scope_types' => ['nullable', 'array', 'required_if:scope,types'],
            'scope_types.*' => ['string', Rule::in(array_keys(app(PurchasableResolver::class)->types()))],
            'discount_type' => ['required', Rule::enum(CouponType::class)],
            'value' => ['required', 'integer', 'min:1', $this->input('discount_type') === 'percent' ? 'max:100' : 'max:100000000'],
            'max_uses_per_user' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'max_uses_total' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'min_order_amount' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'Lettres majuscules, chiffres, tirets et soulignés uniquement.',
            'code.unique' => 'Ce code existe déjà.',
            'value.max' => 'Un pourcentage ne peut pas dépasser 100.',
            'scope_types.required_if' => 'Choisissez au moins un type d’élément.',
        ];
    }

    public function payload(): array
    {
        $data = $this->validated();
        $data['scope_types'] = $data['scope'] === CouponScope::Types->value ? array_values($data['scope_types'] ?? []) : null;
        if (! empty($data['expires_at'])) {
            $data['expires_at'] = Carbon::parse($data['expires_at'])->endOfDay();
        }

        return $data;
    }
}
