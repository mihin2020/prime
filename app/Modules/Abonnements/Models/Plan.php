<?php

declare(strict_types=1);

namespace App\Modules\Abonnements\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Core\Contracts\Purchasable;
use App\Models\User;
use App\Modules\Abonnements\Enums\PlanPeriod;
use App\Modules\Abonnements\Enums\PlanStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Formule d'abonnement vendable (type « subscription »).
 *
 * @property int $id
 * @property string $ulid
 * @property string $name
 * @property string $slug
 * @property ?string $description
 * @property int $price
 * @property PlanPeriod $period
 * @property int $trial_days
 * @property PlanStatus $status
 * @property int $position
 */
class Plan extends Model implements Purchasable
{
    use HasPublicUlid;

    public const PURCHASABLE_TYPE = 'subscription';

    /** Un abonné peut racheter (renouveler) quand il reste moins de 7 jours. */
    public const RENEW_WINDOW_DAYS = 7;

    protected $table = 'subscription_plans';

    protected $fillable = ['name', 'slug', 'description', 'price', 'period', 'trial_days', 'status', 'position'];

    protected function casts(): array
    {
        return ['price' => 'integer', 'trial_days' => 'integer', 'position' => 'integer', 'period' => PlanPeriod::class, 'status' => PlanStatus::class];
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'plan_id');
    }

    /** @return list<string> ulid des cours inclus */
    public function courseUlids(): array
    {
        return DB::table('subscription_plan_courses')->where('plan_id', $this->id)->pluck('course_ulid')->all();
    }

    /** @param  list<string>  $ulids */
    public function syncCourses(array $ulids): void
    {
        DB::table('subscription_plan_courses')->where('plan_id', $this->id)->delete();
        foreach (array_unique($ulids) as $ulid) {
            DB::table('subscription_plan_courses')->insert(['plan_id' => $this->id, 'course_ulid' => $ulid]);
        }
    }

    /** L'essai gratuit n'est offert qu'une fois par utilisateur et par formule. */
    public function trialAvailableFor(?User $user): bool
    {
        if ($this->trial_days <= 0) {
            return false;
        }

        return $user === null || ! Subscription::query()->where('user_id', $user->id)->where('plan_id', $this->id)->exists();
    }

    public function purchasableTitle(): string
    {
        return 'Abonnement '.$this->name.' ('.$this->period->label().')';
    }

    public function purchasablePrice(?User $buyer = null): int
    {
        return $this->trialAvailableFor($buyer) && $buyer !== null ? 0 : $this->price;
    }

    public function isPurchasable(?User $buyer = null): bool
    {
        return $this->purchaseBlockReason($buyer) === null;
    }

    public function purchaseBlockReason(?User $buyer = null): ?string
    {
        if ($this->status !== PlanStatus::Active) {
            return 'Cette formule n’est plus proposée.';
        }
        if ($buyer !== null) {
            $current = Subscription::query()->where('user_id', $buyer->id)->where('plan_id', $this->id)->latest('id')->get()
                ->first(fn (Subscription $s) => $s->grantsAccess());
            if ($current !== null && $current->current_period_end->gt(now()->addDays(self::RENEW_WINDOW_DAYS)) && $current->status->value !== 'cancelled') {
                return 'Vous êtes déjà abonné à cette formule.';
            }
        }

        return null;
    }

    public function purchasableType(): string
    {
        return self::PURCHASABLE_TYPE;
    }

    public function purchasableUrl(): ?string
    {
        return route('abonnements.index');
    }
}
