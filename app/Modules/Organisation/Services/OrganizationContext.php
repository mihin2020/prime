<?php

declare(strict_types=1);

namespace App\Modules\Organisation\Services;

use App\Models\User;
use App\Modules\Organisation\Models\Organization;

/** Détermine l'organisation d'un utilisateur : jamais une autre (scoping strict). */
class OrganizationContext
{
    public function for(User $user): ?Organization
    {
        return Organization::query()->where('owner_user_id', $user->id)->first()
            ?? Organization::query()->whereHas('members', fn ($m) => $m->where('user_id', $user->id)->where('role', 'admin')->where('status', 'active'))->first();
    }

    public function require(User $user): Organization
    {
        return $this->for($user) ?? abort(404, 'Aucune organisation n’est rattachée à ce compte.');
    }
}
