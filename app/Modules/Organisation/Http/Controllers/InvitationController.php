<?php

declare(strict_types=1);

namespace App\Modules\Organisation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Organisation\Models\Member;
use App\Modules\Organisation\Services\MemberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/** Création du compte d'un collaborateur invité (lien signé). */
class InvitationController extends Controller
{
    public function show(Member $member): Response
    {
        $member->load('organization');

        return Inertia::render('Organisation/Invitation', [
            'member' => ['name' => $member->name, 'email' => $member->email, 'organization' => $member->organization->name, 'active' => $member->isActive()],
            'has_account' => User::query()->where('email', $member->email)->exists(),
        ]);
    }

    public function accept(Request $request, Member $member, MemberService $members): RedirectResponse
    {
        if ($member->isActive()) {
            return to_route('login')->with('success', 'Votre compte est déjà actif : connectez-vous.');
        }
        $hasAccount = User::query()->where('email', $member->email)->exists();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'password' => $hasAccount ? ['nullable'] : ['required', 'confirmed', Password::min(8)],
        ]);
        $members->accept($member, $data['name'], (string) ($data['password'] ?? ''));

        return to_route('login')->with('success', 'Votre compte est prêt : connectez-vous avec '.$member->email.'.');
    }
}
