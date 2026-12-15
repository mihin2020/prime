<?php

declare(strict_types=1);

namespace App\Modules\Abonnements\Services;

use App\Models\User;
use App\Modules\Abonnements\Models\Subscription;
use Illuminate\Support\Facades\DB;

/**
 * Un abonnement en cours (période payée, essai, ou grâce de 3 jours après échéance) donne-t-il accès à ce cours ?
 * À brancher par le module Cours (contrat : aucune donnée d'un autre utilisateur n'est lue).
 */
class SubscriptionAccess
{
    public function grants(User $user, string $courseUlid): bool
    {
        $planIds = DB::table('subscription_plan_courses')->where('course_ulid', $courseUlid)->select('plan_id');

        return Subscription::query()->where('user_id', $user->id)->whereNull('ended_at')
            ->where('status', '!=', 'expired')->whereIn('plan_id', $planIds)->get()
            ->contains(fn (Subscription $s) => $s->grantsAccess());
    }
}
