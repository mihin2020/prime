<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Concerns\HasPublicUlid;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * Utilisateur de la plateforme (apprenant, formateur, organisation, personnel).
 * Les champs sensibles (rôles, statut) ne sont jamais en affectation de masse (RBAC-05).
 */
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPublicUlid, HasRoles, Notifiable, SoftDeletes, TwoFactorAuthenticatable;

    /** Rôles dont l'espace se trouve dans l'administration (garde « admin » du CDC). */
    public const STAFF_ROLES = ['super-admin', 'staff'];

    protected $fillable = [
        'name', 'first_name', 'last_name', 'email', 'password',
        'phone', 'job_title', 'city', 'country', 'locale',
    ];

    protected $attributes = ['first_name' => null, 'last_name' => null, 'must_change_password' => false, 'locale' => 'fr'];

    protected $hidden = [
        'id', 'password', 'remember_token',
        'two_factor_secret', 'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }

    /** Le nom affiché suit toujours le prénom et le nom. */
    protected static function booted(): void
    {
        static::saving(function (User $user): void {
            $full = trim($user->first_name.' '.$user->last_name);
            if ($full !== '' && $user->isDirty(['first_name', 'last_name']) && ! $user->isDirty('name')) {
                $user->name = $full;
            }
        });
    }

    public function isStaff(): bool
    {
        return $this->hasAnyRole(self::STAFF_ROLES);
    }

    /**
     * Espace d'arrivée après connexion, selon le rôle principal.
     */
    public function homeRoute(): string
    {
        return match (true) {
            $this->isStaff() => 'admin.dashboard',
            $this->hasRole('organization') => 'organisation.dashboard',
            $this->hasRole('instructor') => 'formateur.dashboard',
            default => 'apprenant.dashboard',
        };
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];

        return mb_strtoupper(collect($parts)->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode(''));
    }
}
