<?php

use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\CohortEnrollment;
use App\Modules\Programmes\Models\Programme;

require_once __DIR__.'/helpers.php';

it('met une cohorte à la corbeille, masque ses inscriptions puis restaure tout', function () {
    $cohort = cohortFixture();
    $student = userWithRole('student');
    $cohort->enrollments()->create(['user_id' => $student->id, 'status' => 'active', 'source' => 'admin', 'enrolled_at' => now()]);
    $admin = userWithRole('super-admin');

    $this->actingAs($admin)->delete(route('admin.programmes.cohorts.destroy', $cohort))->assertRedirect(route('admin.programmes.index'));
    $this->assertSoftDeleted($cohort);
    expect(CohortEnrollment::query()->count())->toBe(0);
    $this->actingAs($student)->get(route('apprenant.formations'))->assertOk();
    $this->actingAs($student)->get(route('apprenant.sessions'))->assertOk();
    $this->actingAs($admin)->get(route('admin.programmes.index', ['onglet' => 'corbeille']))->assertOk()
        ->assertInertia(fn ($p) => $p->has('cohorts', 1));

    $this->actingAs($admin)->post(route('admin.programmes.cohorts.restore', $cohort))->assertSessionHas('success');
    expect(Cohort::query()->count())->toBe(1)->and(CohortEnrollment::query()->count())->toBe(1);
});

it('supprime un programme avec ses cohortes et ne restaure que celles-ci', function () {
    $programme = programmeFixture();
    $older = cohortFixture(['name' => 'Déjà supprimée'], $programme);
    cohortFixture([], $programme);
    $admin = userWithRole('super-admin');
    $this->actingAs($admin)->delete(route('admin.programmes.cohorts.destroy', $older));
    $this->travel(5)->minutes();

    $this->actingAs($admin)->delete(route('admin.programmes.destroy', $programme))->assertSessionHas('success');
    expect(Programme::query()->count())->toBe(0)->and(Cohort::query()->count())->toBe(0);
    $this->actingAs($admin)->post(route('admin.programmes.cohorts.restore', $older))->assertSessionHas('error');

    $this->actingAs($admin)->post(route('admin.programmes.restore', $programme))->assertSessionHas('success');
    expect(Programme::query()->count())->toBe(1)->and(Cohort::query()->count())->toBe(1);
});

it('refuse la suppression à un apprenant et à un formateur', function () {
    $cohort = cohortFixture();
    foreach (['student', 'instructor'] as $role) {
        $this->actingAs(userWithRole($role))->delete(route('admin.programmes.cohorts.destroy', $cohort))->assertForbidden();
    }
});
