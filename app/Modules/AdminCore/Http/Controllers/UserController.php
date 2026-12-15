<?php

declare(strict_types=1);

namespace App\Modules\AdminCore\Http\Controllers;

use App\Core\Permissions\PermissionCatalog;
use App\Models\User;
use App\Notifications\AccountCreated;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/** Gestion des utilisateurs par l'administration (CDC §4, §11.1). */
class UserController
{
    /** Formateurs : la même liste, filtrée sur ce rôle. */
    public function instructors(Request $request): Response
    {
        $request->query->set('role', 'instructor');

        return $this->index($request);
    }

    public function index(Request $request): Response
    {
        $users = $this->filtered($request)->with('roles:id,name')->orderBy('name')->paginate(20)->withQueryString();

        return Inertia::render('Admin/Utilisateurs/Index', [
            'users' => $users->through(fn (User $u): array => $this->row($u)),
            'filters' => $request->only(['q', 'role', 'status']),
            'roles' => $this->roleLabels(),
            'instructors_only' => $request->routeIs('admin.instructors.index'),
        ]);
    }

    public function show(Request $request, string $user): Response
    {
        $target = User::query()->where('ulid', $user)->with('roles:id,name')->firstOrFail();

        return Inertia::render('Admin/Utilisateurs/Show', [
            'target' => [...$this->row($target), 'first_name' => $target->first_name, 'last_name' => $target->last_name, 'phone' => $target->phone,
                'job_title' => $target->job_title, 'city' => $target->city, 'country' => $target->country,
                'two_factor' => $target->two_factor_confirmed_at !== null, 'email_verified' => $target->email_verified_at !== null],
            'assignable' => $this->assignableRoles($request->user()),
            'roles' => $this->roleLabels(),
            'is_self' => $target->is($request->user()),
            'can_edit' => $this->mayManage($request->user(), $target),
            'activity' => Activity::query()->where('causer_type', User::class)->where('causer_id', $target->id)->latest('id')->limit(15)
                ->get(['description', 'log_name', 'created_at'])->map(fn ($a): array => ['description' => $a->description, 'module' => $a->log_name, 'created_at' => $a->created_at?->toIso8601String()]),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Admin/Utilisateurs/Create', ['assignable' => $this->assignableRoles($request->user()), 'roles' => $this->roleLabels(), 'role' => $request->query('role')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'last_name' => ['required', 'string', 'max:80'],
            'first_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'role' => ['required', Rule::in($this->assignableRoles($request->user()))],
        ], [], ['last_name' => 'nom', 'first_name' => 'prénom', 'role' => 'rôle']);

        $password = Str::password(12, symbols: false);
        $user = new User([...collect($data)->except(['role', 'email'])->all(), 'email' => mb_strtolower($data['email']), 'password' => $password]);
        $user->forceFill(['status' => 'active', 'email_verified_at' => now(), 'must_change_password' => true])->save();
        $user->assignRole($data['role']);
        activity('users')->event('user_created')->causedBy($request->user())->performedOn($user)->withProperties(['role' => $data['role']])->log('Compte créé par l’administration');

        return to_route('admin.users.show', $user->ulid)->with(...$this->sendCredentials($user, $password, 'Compte créé.'));
    }

    /** Nouveau mot de passe provisoire, envoyé par e-mail. */
    public function resendCredentials(Request $request, string $user): RedirectResponse
    {
        $target = $this->target($request, $user);
        abort_if($target->is($request->user()) || $target->status !== 'active', 403, 'Envoi impossible pour ce compte.');
        $password = Str::password(12, symbols: false);
        $target->forceFill(['password' => $password, 'must_change_password' => true])->save();
        $this->dropSessions($target);
        activity('users')->event('credentials_sent')->causedBy($request->user())->performedOn($target)->log('Nouveaux identifiants envoyés');

        return back()->with(...$this->sendCredentials($target, $password, 'Nouveau mot de passe créé.'));
    }

    /** @return array{0: string, 1: string} message flash (clé, texte) */
    private function sendCredentials(User $user, string $password, string $prefix): array
    {
        $role = (string) $user->getRoleNames()->first();
        try {
            $user->notify(new AccountCreated($password, PermissionCatalog::ROLES[$role] ?? $role));
        } catch (TransportExceptionInterface $e) {
            report($e);

            return ['error', $prefix.' L’e-mail n’est pas parti : vérifiez la messagerie puis utilisez « Renvoyer les identifiants ».'];
        }

        return ['success', $prefix.' Les identifiants ont été envoyés à '.$user->email.'.'];
    }

    public function update(Request $request, string $user): RedirectResponse
    {
        $target = $this->target($request, $user);
        $target->update($request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:30'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:80'],
            'country' => ['nullable', 'string', 'size:2', 'alpha:ascii'],
        ], [], ['last_name' => 'nom', 'first_name' => 'prénom']));
        activity('users')->event('user_updated')->causedBy($request->user())->performedOn($target)->log('Profil modifié par l’administration');

        return back()->with('success', 'Utilisateur mis à jour.');
    }

    public function changeRole(Request $request, string $user): RedirectResponse
    {
        $target = $this->target($request, $user);
        abort_if($target->is($request->user()), 403, 'Vous ne pouvez pas modifier votre propre rôle.');
        $data = $request->validate(['role' => ['required', Rule::in($this->assignableRoles($request->user()))]]);

        $previous = $target->getRoleNames()->all();
        $target->syncRoles([$data['role']]);
        activity('users')->event('role_changed')->causedBy($request->user())->performedOn($target)
            ->withProperties(['from' => $previous, 'to' => $data['role']])->log('Rôle modifié');

        return back()->with('success', 'Rôle mis à jour.');
    }

    public function suspend(Request $request, string $user): RedirectResponse
    {
        $target = $this->target($request, $user);
        abort_if($target->is($request->user()), 403, 'Vous ne pouvez pas suspendre votre propre compte.');
        $target->forceFill(['status' => 'suspended'])->save();
        $this->dropSessions($target);
        activity('users')->event('user_suspended')->causedBy($request->user())->performedOn($target)->log('Compte suspendu');

        return back()->with('success', 'Compte suspendu et sessions fermées.');
    }

    public function reactivate(Request $request, string $user): RedirectResponse
    {
        $target = $this->target($request, $user);
        abort_if($target->status === 'anonymized', 422, 'Un compte anonymisé ne peut pas être réactivé.');
        $target->forceFill(['status' => 'active'])->save();
        activity('users')->event('user_reactivated')->causedBy($request->user())->performedOn($target)->log('Compte réactivé');

        return back()->with('success', 'Compte réactivé.');
    }

    public function forceLogout(Request $request, string $user): RedirectResponse
    {
        $target = $this->target($request, $user);
        $this->dropSessions($target);
        activity('users')->event('user_logged_out')->causedBy($request->user())->performedOn($target)->log('Déconnexion forcée');

        return back()->with('success', 'Toutes les sessions de l’utilisateur ont été fermées.');
    }

    /** Droit à l'effacement : les données personnelles sont supprimées, les traces comptables restent rattachées. */
    public function anonymize(Request $request, string $user): RedirectResponse
    {
        $target = $this->target($request, $user);
        abort_if($target->is($request->user()) || $target->hasRole('super-admin'), 403, 'Ce compte ne peut pas être anonymisé.');
        $request->validate(['confirm' => ['required', 'in:ANONYMISER']]);

        $this->dropSessions($target);
        $target->forceFill([
            'name' => 'Utilisateur anonymisé', 'first_name' => null, 'last_name' => null,
            'email' => 'anonyme-'.$target->ulid.'@anonyme.invalid', 'phone' => null, 'job_title' => null, 'city' => null,
            'password' => Str::password(40), 'status' => 'anonymized', 'remember_token' => null,
            'two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null,
        ])->save();
        $target->syncRoles([]);
        activity('users')->event('user_anonymized')->causedBy($request->user())->performedOn($target)->log('Compte anonymisé (droit à l’effacement)');

        return to_route('admin.users.index')->with('success', 'Compte anonymisé.');
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->with('roles:id,name')->orderBy('id');
        activity('users')->event('users_exported')->causedBy($request->user())->log('Export CSV des utilisateurs');

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Identifiant', 'Nom', 'Prénom', 'E-mail', 'Téléphone', 'Rôle', 'Statut', 'Inscription', 'Dernière connexion'], ';');
            $query->each(function (User $u) use ($out): void {
                fputcsv($out, [$u->ulid, $u->last_name ?: $u->name, $u->first_name, $u->email, $u->phone, $u->getRoleNames()->implode(', '), $u->status, $u->created_at?->toDateString(), $u->last_login_at?->toDateTimeString()], ';');
            });
            fclose($out);
        }, 'utilisateurs-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filtered(Request $request): Builder
    {
        return User::query()
            ->when($request->query('q'), fn (Builder $q, string $term) => $q->where(fn (Builder $w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")))
            ->when($request->query('role'), fn (Builder $q, string $role) => $q->role($role))
            ->when($request->query('status'), fn (Builder $q, string $status) => $q->where('status', $status));
    }

    /** @return array<string, mixed> */
    private function row(User $u): array
    {
        return [
            'ulid' => $u->ulid, 'name' => $u->name, 'email' => $u->email, 'status' => $u->status,
            'roles' => $u->roles->pluck('name')->values(), 'last_login_at' => $u->last_login_at?->toIso8601String(),
            'created_at' => $u->created_at?->toIso8601String(),
        ];
    }

    private function target(Request $request, string $ulid): User
    {
        $target = User::query()->where('ulid', $ulid)->firstOrFail();
        abort_unless($this->mayManage($request->user(), $target), 403, 'Seul un super-administrateur peut modifier ce compte.');

        return $target;
    }

    /** Un super-administrateur n'est modifiable que par un autre super-administrateur. */
    private function mayManage(User $actor, User $target): bool
    {
        return ! $target->hasRole('super-admin') || $actor->hasRole('super-admin');
    }

    /** @return list<string> */
    private function assignableRoles(User $actor): array
    {
        return Role::query()->orderBy('name')->pluck('name')
            ->reject(fn (string $r): bool => $r === 'super-admin' && ! $actor->hasRole('super-admin'))->values()->all();
    }

    /** @return array<string, string> */
    private function roleLabels(): array
    {
        return PermissionCatalog::ROLES + Role::query()->pluck('name', 'name')->all();
    }

    private function dropSessions(User $user): void
    {
        $user->forceFill(['remember_token' => null])->save();
        if (config('session.driver') === 'database' && Schema::hasTable(config('session.table', 'sessions'))) {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }
}
