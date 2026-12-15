<?php

declare(strict_types=1);

namespace App\Modules\Abonnements\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Abonnements\Enums\PlanStatus;
use App\Modules\Abonnements\Models\Plan;
use App\Modules\Abonnements\Services\PlanPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Page publique des tarifs d'abonnement. */
class PublicController extends Controller
{
    public function index(Request $request, PlanPresenter $presenter): Response
    {
        $titles = $presenter->courseTitles();
        $user = $request->user();

        return Inertia::render('Public/Abonnements/Index', [
            'plans' => Plan::query()->where('status', PlanStatus::Active->value)->orderBy('position')->orderBy('price')->get()
                ->map(fn (Plan $p) => [
                    ...$presenter->toArray($p, $titles),
                    'trial_available' => $p->trial_days > 0 && ($user === null || $p->trialAvailableFor($user)),
                    'purchasable' => $p->isPurchasable($user),
                    'block_reason' => $p->purchaseBlockReason($user),
                ])->values(),
        ]);
    }
}
