<?php

declare(strict_types=1);

namespace App\Modules\AdminCore\Http\Controllers;

use App\Core\Permissions\PermissionCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Matrice rôles × permissions (CDC §4) : le super-administrateur et les 6 rôles de base sont protégés. */
class RoleController
{
    public function index(PermissionCatalog $catalog): Response
    {
        $roles = Role::query()->with('permissions:id,name')->withCount('users')->orderBy('id')->get();

        return Inertia::render('Admin/Roles/Index', [
            'roles' => $roles->map(fn (Role $r): array => [
                'id' => $r->id, 'name' => $r->name, 'label' => PermissionCatalog::ROLES[$r->name] ?? $r->name,
                'base' => array_key_exists($r->name, PermissionCatalog::ROLES), 'locked' => $r->name === 'super-admin',
                'users_count' => $r->users_count, 'permissions' => $r->permissions->pluck('name')->values(),
            ]),
            'groups' => collect($catalog->grouped())->map(fn (array $perms, string $module): array => [
                'module' => $module, 'permissions' => collect($perms)->map(fn ($label, $name): array => ['name' => $name, 'label' => $label])->values(),
            ])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9-]+$/', Rule::notIn(array_keys(PermissionCatalog::ROLES)), Rule::unique('roles', 'name')->where('guard_name', 'web')],
        ], ['name.regex' => 'Utilisez uniquement des minuscules, chiffres et tirets.']);
        Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        activity('roles')->event('role_created')->causedBy($request->user())->withProperties(['role' => $data['name']])->log('Rôle créé');

        return back()->with('success', 'Rôle créé.');
    }

    public function update(Request $request, Role $role, PermissionCatalog $catalog): RedirectResponse
    {
        abort_if($role->name === 'super-admin', 403, 'Le rôle super-administrateur n’est pas modifiable.');
        $all = collect($catalog->grouped())->flatMap(fn (array $p): array => array_keys($p))->all();
        $data = $request->validate(['permissions' => ['present', 'array'], 'permissions.*' => [Rule::in($all)]]);

        $before = $role->permissions->pluck('name')->all();
        $role->syncPermissions($data['permissions']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        activity('roles')->event('role_permissions_changed')->causedBy($request->user())
            ->withProperties(['role' => $role->name, 'added' => array_values(array_diff($data['permissions'], $before)), 'removed' => array_values(array_diff($before, $data['permissions']))])
            ->log('Permissions du rôle modifiées');

        return back()->with('success', 'Permissions enregistrées.');
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        abort_if(array_key_exists($role->name, PermissionCatalog::ROLES), 403, 'Les rôles de base ne peuvent pas être supprimés.');
        abort_if($role->users()->exists(), 422, 'Ce rôle est encore attribué à des utilisateurs.');
        $role->delete();
        activity('roles')->event('role_deleted')->causedBy($request->user())->withProperties(['role' => $role->name])->log('Rôle supprimé');

        return back()->with('success', 'Rôle supprimé.');
    }
}
