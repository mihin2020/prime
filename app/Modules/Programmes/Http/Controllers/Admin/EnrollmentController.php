<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Programmes\Enums\EnrollmentSource;
use App\Modules\Programmes\Http\Requests\AdminEnrollRequest;
use App\Modules\Programmes\Http\Requests\EnrollmentResultRequest;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\CohortEnrollment;
use App\Modules\Programmes\Services\EnrollmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Inscrits d'une cohorte : ajout manuel, résultat de validation finale, annulation. */
class EnrollmentController
{
    public function __construct(private readonly EnrollmentService $enrollments) {}

    public function store(AdminEnrollRequest $request, Cohort $cohort): RedirectResponse
    {
        $user = User::query()->where('email', $request->validated('email'))->first();
        if ($user === null) {
            return back()->withErrors(['email' => 'Aucun compte n’existe avec cette adresse. La personne doit d’abord créer son compte.']);
        }
        if ($cohort->isEnrolled($user)) {
            return back()->withErrors(['email' => 'Cette personne est déjà inscrite à la cohorte.']);
        }

        $this->enrollments->enroll($cohort, $user, EnrollmentSource::Admin);
        activity('programmes')->causedBy($request->user())->performedOn($cohort)->withProperties(['user' => $user->ulid])->log('enrollment.added');

        return back()->with('success', "{$user->name} est inscrit(e) à la cohorte.");
    }

    public function update(EnrollmentResultRequest $request, CohortEnrollment $enrollment): RedirectResponse
    {
        $enrollment->forceFill($request->validated())->save();

        return back()->with('success', 'Résultat de la validation finale enregistré.');
    }

    public function destroy(Request $request, CohortEnrollment $enrollment): RedirectResponse
    {
        $enrollment->load('cohort');
        $this->enrollments->cancel($enrollment->cohort, $enrollment->user_id);
        activity('programmes')->causedBy($request->user())->performedOn($enrollment->cohort)->withProperties(['enrollment' => $enrollment->ulid])->log('enrollment.cancelled');

        return back()->with('success', 'Inscription annulée.');
    }
}
