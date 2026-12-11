<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Http\Controllers\Admin;

use App\Modules\Programmes\Http\Requests\AttendanceRequest;
use App\Modules\Programmes\Http\Requests\RescheduleSessionRequest;
use App\Modules\Programmes\Http\Requests\SessionUpdateRequest;
use App\Modules\Programmes\Models\CohortSession;
use App\Modules\Programmes\Services\AttendanceSheet;
use App\Modules\Programmes\Services\SessionGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;

/** Séances : lien de réunion, enregistrement, statut, report et feuille de présence. */
class SessionController
{
    public function update(SessionUpdateRequest $request, CohortSession $session, SessionGenerator $generator): RedirectResponse
    {
        $session->fill($request->validated())->save();
        $session->load('cohort');
        $generator->renumber($session->cohort);

        return back()->with('success', 'Séance enregistrée.');
    }

    public function reschedule(RescheduleSessionRequest $request, CohortSession $session, SessionGenerator $generator): RedirectResponse
    {
        $start = CarbonImmutable::parse($request->validated('date').' '.$request->validated('time'), 'UTC');
        $generator->reschedule($session, $start);
        activity('programmes')->causedBy($request->user())->performedOn($session)->log('session.rescheduled');

        return back()->with('success', 'Séance reportée.');
    }

    public function attendance(AttendanceRequest $request, CohortSession $session, AttendanceSheet $sheet): RedirectResponse
    {
        abort_unless($request->user()->can('programmes.programme.manage'), 403);
        $count = $sheet->record($session, $request->validated('rows'), $request->user());

        return back()->with('success', "Présence enregistrée pour {$count} inscrit(s).");
    }
}
