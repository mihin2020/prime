<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Modules\Commerce\Enums\CouponScope;
use App\Modules\Commerce\Enums\CouponType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Code promo (CPN-01 à 03, CPN-06). */
class Coupon extends Model
{
    use HasPublicUlid;

    protected $fillable = [
        'code', 'description', 'scope', 'scope_types', 'discount_type', 'value',
        'max_uses_per_user', 'max_uses_total', 'min_order_amount', 'starts_at', 'expires_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'scope' => CouponScope::class,
            'scope_types' => 'array',
            'discount_type' => CouponType::class,
            'value' => 'integer',
            'max_uses_per_user' => 'integer',
            'max_uses_total' => 'integer',
            'min_order_amount' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'archived_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(CouponRedemption::class);
    }

    /** Utilisations « comptées » : celles des commandes ni échouées ni annulées. */
    public function countedRedemptions(): HasMany
    {
        return $this->redemptions()->whereHas('order', fn (Builder $q) => $q->whereNotIn('status', ['failed', 'cancelled']));
    }

    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function appliesToType(string $type): bool
    {
        return $this->scope === CouponScope::Global || in_array($type, $this->scope_types ?? [], true);
    }

    public function valueLabel(): string
    {
        return $this->discount_type === CouponType::Percent
            ? $this->value.' %'
            : number_format($this->value, 0, ',', ' ').' FCFA';
    }
}
