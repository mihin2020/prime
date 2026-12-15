<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Http\Controllers;

use App\Models\User;
use App\Modules\Cours\Enums\EnrollmentStatus;
use App\Modules\Cours\Enums\LessonType;
use App\Modules\Cours\Models\CourseEnrollment;
use App\Modules\Cours\Models\CourseLesson;
use App\Modules\Cours\Models\LessonProgress;
use App\Modules\Cours\Services\LessonMeetings;
use App\Modules\LiveClass\Models\LiveParticipant;
use App\Modules\LiveClass\Services\AttendanceProcessor;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\CohortSession;
use App\Modules\Programmes\Services\ProgrammePresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Espace formateur : toutes mes classes en direct, qu'il s'agisse des séances des cohortes
 * (programmes certifiants) ou des classes en direct placées dans mes cours en ligne.
 */
class InstructorController
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $rows = $this->cohortRows($user)->concat($this->courseRows($user));

        $upcoming = $rows->filter(fn (array $r) => $r['ends_at'] >= now()->toIso8601String())->sortBy('starts_at')->take(40)->values();
        $past = $rows->filter(fn (array $r) => $r['ends_at'] < now()->toIso8601String())->sortByDesc('starts_at')->take(20)->values();

        return Inertia::render('Formateur/Live/Index', ['upcoming' => $upcoming, 'past' => $past]);
    }

    /** @return Collection<int, array<string, mixed>> */
    private function cohortRows($user): Collection
    {
        $cohortIds = Cohort::query()->whereHas('programme', fn (Builder $q) => $q->taughtBy($user))->pluck('id');

        return CohortSession::query()->whereIn('cohort_id', $cohortIds)->counted()->with('cohort.programme')->get()
            ->map(fn (CohortSession $s) => [
                'key' => 'c'.$s->ulid,
                'kind' => 'cohort',
                'title' => $s->cohort->programme->title.' · séance '.$s->number.($s->title ? ' · '.$s->title : ''),
                'context' => $s->cohort->name,
                'starts_at' => ProgrammePresenter::iso($s->starts_at),
                'ends_at' => ProgrammePresenter::iso($s->ends_at),
                'meeting_url' => $s->effectiveMeetingUrl(),
                'recording_url' => $s->recording_url,
                'joinable' => $s->isJoinable(),
                'attendees' => null,
                'tracked' => false,
                'pending' => [],
                'candidates' => [],
                'manage_url' => route('formateur.cohorts.show', ['cohort' => $s->cohort->ulid, 'seance' => $s->ulid]),
                'manage_label' => 'Présence',
            ]);
    }

    /** @return Collection<int, array<string, mixed>> */
    private function courseRows($user): Collection
    {
        if (! Schema::hasTable('course_lessons')) {
            return collect();
        }
        $lessons = CourseLesson::query()
            ->where('type', LessonType::Live->value)
            ->whereNotNull('live_starts_at')
            ->whereHas('course', fn (Builder $q) => $q->taughtBy($user))
            ->with('course')
            ->get();
        $meetings = app(LessonMeetings::class);
        $tracked = $meetings->trackedIds($lessons->modelKeys());
        $pending = LiveParticipant::query()->whereIn('course_lesson_id', $lessons->modelKeys())->where('status', LiveParticipant::PENDING)->orderBy('name')->get()->groupBy('course_lesson_id');
        $candidates = CourseEnrollment::query()->whereIn('course_id', $lessons->pluck('course_id')->unique())->where('status', EnrollmentStatus::Active->value)->with('user')->get()
            ->groupBy('course_id')->map(fn ($rows) => $rows->map(fn ($e) => ['ulid' => $e->user->ulid, 'name' => $e->user->name])->sortBy('name')->values()->all());
        $joined = LessonProgress::query()->whereIn('lesson_id', $lessons->modelKeys())->selectRaw('lesson_id, count(*) as n')->groupBy('lesson_id')->pluck('n', 'lesson_id');

        return $lessons->map(fn (CourseLesson $l) => [
            'tracked' => in_array($l->id, $tracked, true),
            'pending' => ($pending[$l->id] ?? collect())->map(fn (LiveParticipant $p) => ['id' => $p->id, 'name' => $p->name ?: $p->email, 'minutes' => $p->minutes])->values(),
            'candidates' => isset($pending[$l->id]) ? ($candidates[$l->course_id] ?? []) : [],
            'key' => 'l'.$l->ulid,
            'kind' => 'course',
            'title' => $l->title,
            'context' => 'Cours en ligne : '.$l->course->title,
            'starts_at' => ProgrammePresenter::iso($l->live_starts_at),
            'ends_at' => ProgrammePresenter::iso($l->liveEndsAt()),
            'meeting_url' => $l->external_url,
            'recording_url' => $l->video_url,
            'joinable' => $l->liveState() === 'open',
            'attendees' => (int) ($joined[$l->id] ?? 0),
            'manage_url' => route('formateur.courses.curriculum', $l->course->ulid),
            'manage_label' => 'Modifier',
        ]);
    }

    /** Rapproche un participant non reconnu (nom différent de celui du compte) d'un apprenant inscrit au cours. */
    public function resolve(Request $request, LiveParticipant $participant, AttendanceProcessor $attendance): RedirectResponse
    {
        abort_if($participant->course_lesson_id === null, 404);
        $lesson = $participant->lesson()->with('course')->firstOrFail();
        abort_unless($request->user()->isStaff() || $lesson->course->instructors()->whereKey($request->user()->id)->exists(), 403);
        $request->validate(['user' => ['nullable', 'string', 'size:26']]);

        $userId = null;
        if ($request->filled('user')) {
            $userId = User::query()->where('ulid', $request->string('user')->toString())->value('id');
            $enrolled = $userId !== null && CourseEnrollment::query()->where('course_id', $lesson->course_id)->where('user_id', $userId)->where('status', EnrollmentStatus::Active->value)->exists();
            abort_unless($enrolled, 422, 'Cet utilisateur n’est pas inscrit à ce cours.');
        }
        $attendance->resolve($participant, $userId);

        return back()->with('success', $userId ? 'Participant rapproché : la leçon est validée s’il a été assez présent.' : 'Participant ignoré.');
    }
}
