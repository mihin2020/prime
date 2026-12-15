<?php

declare(strict_types=1);

namespace App\Modules\Abonnements\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Abonnements\Http\Requests\PlanRequest;
use App\Modules\Abonnements\Models\Plan;
use App\Modules\Abonnements\Models\Subscription;
use App\Modules\Abonnements\Services\PlanPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Administration : formules (CRUD) et liste des abonnés. */
class AdminController extends Controller
{
    public function index(Request $request, PlanPresenter $presenter): Response
    {
        $titles = $presenter->courseTitles();
        $tab = $request->query('onglet') === 'abonnes' ? 'abonnes' : 'formules';

        return Inertia::render('Admin/Abonnements/Index', [
            'tab' => $tab,
            'plans' => Plan::query()->withCount('subscriptions')->orderBy('position')->orderBy('price')->get()
                ->map(fn (Plan $p) => [...$presenter->toArray($p, $titles), 'subscriptions_count' => $p->subscriptions_count])->values(),
            'courses' => collect($titles)->map(fn ($title, $ulid) => ['ulid' => $ulid, 'title' => $title])->values(),
            'subscribers' => Subscription::query()->with(['user', 'plan'])->latest('id')->limit(200)->get()->map(fn (Subscription $s) => [
                'ulid' => $s->ulid,
                'user' => $s->user->name,
                'email' => $s->user->email,
                'plan' => $s->plan->name,
                'status_label' => $s->status->label(),
                'status_tone' => $s->status->tone(),
                'period_end' => $s->current_period_end->toIso8601String(),
                'auto_renew' => $s->auto_renew,
            ])->values(),
            'canManage' => (bool) $request->user()->can('subscriptions.plan.manage'),
        ]);
    }

    public function store(PlanRequest $request): RedirectResponse
    {
        $plan = Plan::query()->create($request->safe()->except('course_ulids'));
        $plan->syncCourses($request->validated('course_ulids') ?? []);
        activity('abonnements')->causedBy($request->user())->performedOn($plan)->log('plan.created');

        return back()->with('success', 'Formule créée.');
    }

    public function update(PlanRequest $request, Plan $plan): RedirectResponse
    {
        $plan->update($request->safe()->except('course_ulids'));
        $plan->syncCourses($request->validated('course_ulids') ?? []);
        activity('abonnements')->causedBy($request->user())->performedOn($plan)->log('plan.updated');

        return back()->with('success', 'Formule enregistrée.');
    }

    /** Une formule avec des abonnés est archivée, sinon supprimée. */
    public function destroy(Request $request, Plan $plan): RedirectResponse
    {
        if ($plan->subscriptions()->exists()) {
            $plan->update(['status' => 'archived']);

            return back()->with('success', 'Formule archivée (elle a des abonnés).');
        }
        $plan->delete();

        return back()->with('success', 'Formule supprimée.');
    }
}
