<?php

declare(strict_types=1);

use App\Modules\Metier\Models\CoachingProgram;
use Inertia\Testing\AssertableInertia as Assert;

it('affiche au formateur ses séances en direct', function () {
    $this->actingAs(userWithRole('instructor'))
        ->get(route('formateur.live.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('Formateur/Live/Index')->has('upcoming')->has('past'));
});

it('affiche au formateur uniquement ses programmes de coaching', function () {
    $coach = userWithRole('instructor');
    $other = userWithRole('instructor');
    CoachingProgram::query()->create(['kind' => 'individual', 'title' => 'Mon parcours', 'coach_user_id' => $coach->id, 'coachee_name' => 'Awa', 'planned_sessions' => 6]);
    CoachingProgram::query()->create(['kind' => 'individual', 'title' => 'Parcours d’un autre', 'coach_user_id' => $other->id, 'planned_sessions' => 4]);

    $this->actingAs($coach)->get(route('formateur.coaching.index'))->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('Formateur/Coaching/Index')->has('programs', 1)->where('programs.0.title', 'Mon parcours')->where('programs.0.held', 0));
});

it('refuse ces pages à un apprenant', function () {
    $student = userWithRole('student');

    $this->actingAs($student)->get(route('formateur.live.index'))->assertForbidden();
    $this->actingAs($student)->get(route('formateur.coaching.index'))->assertForbidden();
});
