<?php

declare(strict_types=1);

namespace App\Modules\Organisation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Organisation\Services\MemberService;
use App\Modules\Organisation\Services\OrganizationContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Collaborateurs de l'organisation : liste, invitation, import CSV, retrait. */
class MemberController extends Controller
{
    public function __construct(private readonly OrganizationContext $context, private readonly MemberService $members) {}

    public function index(Request $request): Response
    {
        $org = $this->context->require($request->user());

        return Inertia::render('Organisation/Members', [
            'organization' => $org->name,
            'members' => $org->members()->orderBy('name')->get()->map(fn ($m) => [
                'id' => $m->ulid, 'name' => $m->name, 'email' => $m->email, 'phone' => $m->phone, 'role' => $m->role, 'status' => $m->status,
                'invited_at' => $m->invited_at?->toIso8601String(), 'joined_at' => $m->joined_at?->toIso8601String(),
            ])->values(),
            'import_report' => $request->session()->pull('import_report'),
            'max_rows' => MemberService::CSV_MAX_ROWS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $org = $this->context->require($request->user());
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:190', Rule::unique('organization_members', 'email')->where('organization_id', $org->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['nullable', Rule::in(['member', 'admin'])],
        ], ['email.unique' => 'Cette adresse e-mail est déjà enregistrée dans votre organisation.']);
        $this->members->invite($org, $data['name'], $data['email'], $data['phone'] ?? null, $data['role'] ?? 'member');

        return back()->with('success', 'Invitation envoyée à '.$data['email'].'.');
    }

    public function import(Request $request): RedirectResponse
    {
        $org = $this->context->require($request->user());
        $request->validate(['file' => ['required', 'file', 'max:512', 'mimes:csv,txt']]);
        $report = $this->members->importCsv($org, $request->file('file')->getRealPath());

        return back()->with('import_report', $report)->with($report['imported'] > 0 ? 'success' : 'error', $report['imported'].' collaborateur(s) invité(s), '.count($report['errors']).' ligne(s) en erreur.');
    }

    public function resend(Request $request, string $member): RedirectResponse
    {
        $org = $this->context->require($request->user());
        $m = $org->members()->where('ulid', $member)->where('status', 'invited')->firstOrFail();
        $this->members->sendInvitation($m, $org);

        return back()->with('success', 'Invitation renvoyée.');
    }

    public function destroy(Request $request, string $member): RedirectResponse
    {
        $org = $this->context->require($request->user());
        $m = $org->members()->where('ulid', $member)->firstOrFail();
        abort_if($m->user_id === $org->owner_user_id, 403, 'Le responsable de l’organisation ne peut pas être retiré.');
        $m->delete();

        return back()->with('success', 'Collaborateur retiré de l’organisation.');
    }
}
