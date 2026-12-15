<?php

declare(strict_types=1);

namespace App\Modules\Organisation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Organisation\Services\Insights;
use App\Modules\Organisation\Services\OrganizationContext;
use App\Modules\Organisation\Services\SeatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Inscriptions de groupe : achat de N places puis affectation aux collaborateurs. */
class GroupController extends Controller
{
    public function __construct(private readonly OrganizationContext $context, private readonly SeatService $seats, private readonly Insights $insights) {}

    public function index(Request $request): Response
    {
        $org = $this->context->require($request->user());

        return Inertia::render('Organisation/Groups', [
            'organization' => $org->name,
            'catalogue' => $this->insights->catalogue(),
            'members' => $org->members()->where('status', 'active')->whereNotNull('user_id')->orderBy('name')->get()->map(fn ($m) => ['id' => $m->ulid, 'name' => $m->name, 'email' => $m->email])->values(),
            'seats' => $org->seats()->with('user')->orderByDesc('id')->limit(200)->get()->map(fn ($s) => [
                'id' => $s->ulid, 'type' => $s->type, 'subject' => $s->subject_ulid, 'status' => $s->status, 'holder' => $s->user?->name,
            ])->values(),
        ]);
    }

    /** Mémorise le choix puis renvoie les paramètres à poster sur `cart.add` (quantité = nombre de collaborateurs). */
    public function prepare(Request $request): JsonResponse
    {
        $org = $this->context->require($request->user());
        $data = $request->validate([
            'type' => ['required', 'in:cohort,course'], 'ulid' => ['required', 'string', 'size:26', 'alpha_num'],
            'members' => ['required', 'array', 'min:1', 'max:100'], 'members.*' => ['string', 'size:26'],
        ]);

        return response()->json($this->seats->prepare($org, $data['type'], $data['ulid'], $data['members']));
    }

    public function assign(Request $request, string $seat): RedirectResponse
    {
        $org = $this->context->require($request->user());
        $data = $request->validate(['member' => ['required', 'string', 'size:26']]);
        $seatModel = $org->seats()->where('ulid', $seat)->firstOrFail();
        $member = $org->members()->where('ulid', $data['member'])->firstOrFail();

        return $this->seats->assign($seatModel, $member)
            ? back()->with('success', 'Place affectée à '.$member->name.'.')
            : back()->with('error', 'Cette place ne peut pas être affectée à ce collaborateur.');
    }
}
