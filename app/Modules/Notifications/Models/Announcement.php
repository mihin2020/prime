<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Models;

use App\Core\Concerns\HasPublicUlid;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Annonce du tableau d'affichage (CDC §12.3). Le contenu est purifié à l'écriture. */
class Announcement extends Model
{
    use HasPublicUlid;

    public const AUDIENCES = [
        'all' => 'Tous les utilisateurs',
        'students' => 'Apprenants',
        'instructors' => 'Formateurs',
        'organizations' => 'Organisations',
        'cohort' => 'Une cohorte',
    ];

    protected $fillable = ['title', 'content', 'audience', 'cohort_id', 'is_published', 'publish_at', 'expires_at', 'pinned', 'created_by'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'pinned' => 'boolean', 'publish_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function scopeLive(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where(fn (Builder $q) => $q->whereNull('publish_at')->orWhere('publish_at', '<=', now()))
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** Annonces publiées dont l'audience inclut cet utilisateur. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $audiences = ['all'];
        if ($user->hasRole('student')) {
            $audiences[] = 'students';
        }
        if ($user->hasRole('instructor')) {
            $audiences[] = 'instructors';
        }
        if ($user->hasRole('organization')) {
            $audiences[] = 'organizations';
        }
        $cohortIds = Schema::hasTable('cohort_enrollments')
            ? DB::table('cohort_enrollments')->where('user_id', $user->id)->where('status', 'active')->pluck('cohort_id')->all()
            : [];

        return $query->live()->where(function (Builder $q) use ($audiences, $cohortIds) {
            $q->whereIn('audience', $audiences)
                ->orWhere(fn (Builder $c) => $c->where('audience', 'cohort')->whereIn('cohort_id', $cohortIds));
        });
    }
}
