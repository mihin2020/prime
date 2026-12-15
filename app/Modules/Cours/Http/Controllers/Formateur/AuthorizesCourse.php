<?php

declare(strict_types=1);

namespace App\Modules\Cours\Http\Controllers\Formateur;

use App\Models\User;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Services\CourseAccess;

/** Un formateur ne gère que ses cours ; l'équipe avec lms.course.manage gère tous les cours. */
trait AuthorizesCourse
{
    protected function authorizeCourse(?User $user, Course $course): void
    {
        abort_unless(app(CourseAccess::class)->canManage($user, $course), 403);
    }

    /** Espace d'affichage de l'éditeur (menu latéral). */
    protected function space(User $user): string
    {
        return $user->isStaff() ? 'admin' : 'formateur';
    }
}
