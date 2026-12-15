<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;

it('affiche au formateur ses séances en direct', function () {
    $this->actingAs(userWithRole('instructor'))
        ->get(route('formateur.live.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('Formateur/Live/Index')->has('upcoming')->has('past'));
});

it('refuse la page des séances en direct à un apprenant', function () {
    $student = userWithRole('student');

    $this->actingAs($student)->get(route('formateur.live.index'))->assertForbidden();
});
