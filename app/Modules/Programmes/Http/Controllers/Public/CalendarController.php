<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Http\Controllers\Public;

use App\Modules\Programmes\Enums\CohortStatus;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\CohortSession;
use App\Modules\Programmes\Models\Programme;
use App\Modules\Programmes\Services\IcsCalendar;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Fichiers ICS : toute la cohorte ou une séance (COH-04). */
class CalendarController
{
    public function __construct(private readonly IcsCalendar $ics) {}

    public function cohort(Request $request, Programme $programme, Cohort $cohort): Response
    {
        $this->ensureVisible($request, $programme, $cohort);
        $sessions = $cohort->sessions()->get();
        $url = route('programmes.show', ['programme' => $programme->slug, 'cohorte' => $cohort->ulid]);

        return $this->respond(
            $this->ics->build($programme->title.' · '.$cohort->name, $sessions, $programme->title, $url),
            'cohorte-'.$cohort->short_code.'.ics',
        );
    }

    public function session(Request $request, CohortSession $session): Response
    {
        $session->load('cohort.programme');
        $cohort = $session->cohort;
        $this->ensureVisible($request, $cohort->programme, $cohort);
        $url = route('programmes.show', ['programme' => $cohort->programme->slug, 'cohorte' => $cohort->ulid]);

        return $this->respond(
            $this->ics->build($cohort->programme->title, [$session], $cohort->programme->title, $url),
            'seance-'.$session->number.'-'.$cohort->short_code.'.ics',
        );
    }

    private function ensureVisible(Request $request, Programme $programme, Cohort $cohort): void
    {
        $isStaff = $request->user()?->can('programmes.programme.view') ?? false;
        abort_unless($isStaff || ($programme->isPublished() && $cohort->status !== CohortStatus::Draft), 404);
    }

    private function respond(string $content, string $filename): Response
    {
        return response($content, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
