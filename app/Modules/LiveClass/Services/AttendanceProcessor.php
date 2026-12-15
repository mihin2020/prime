<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Services;

use App\Modules\Cours\Enums\EnrollmentStatus as CourseEnrollmentStatus;
use App\Modules\Cours\Models\CourseEnrollment;
use App\Modules\Cours\Models\CourseLesson;
use App\Modules\Cours\Services\ProgressService;
use App\Modules\LiveClass\Models\LiveParticipant;
use App\Modules\Programmes\Enums\EnrollmentStatus;
use App\Modules\Programmes\Models\CohortAttendance;
use App\Modules\Programmes\Models\CohortEnrollment;
use App\Modules\Programmes\Models\CohortSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Présence automatique (COH-08, LIVE-07) : cumul des minutes par participant, rapprochement
 * avec les inscrits actifs (e-mail, sinon nom unique), présent si minutes ≥ seuil % de la durée.
 * Une saisie manuelle de présence n'est jamais écrasée.
 */
class AttendanceProcessor
{
    public function __construct(private readonly LiveSettings $settings) {}

    /**
     * @param  list<array{name?: ?string, email?: ?string, join_time?: ?string, leave_time?: ?string, minutes?: int}>  $participants
     * @return array{present: int, absent: int, pending: int}
     */
    public function process(CohortSession $session, array $participants): array
    {
        $duration = max(1, (int) $session->starts_at->diffInMinutes($session->ends_at));

        return $this->run('cohort_session_id', $session->id, $duration, $this->roster($session), $participants,
            fn (int $userId, int $minutes, bool $present) => $this->write($session, $userId, $minutes, $present));
    }

    /**
     * Présence automatique d'une classe en direct placée dans un cours : un apprenant présent
     * (minutes ≥ seuil % de la durée) voit sa leçon validée.
     *
     * @param  list<array{name?: ?string, email?: ?string, join_time?: ?string, leave_time?: ?string, minutes?: int}>  $participants
     * @return array{present: int, absent: int, pending: int}
     */
    public function processLesson(CourseLesson $lesson, array $participants): array
    {
        $duration = max(1, (int) ($lesson->duration_minutes ?: CourseLesson::LIVE_DEFAULT_MINUTES));

        return $this->run('course_lesson_id', $lesson->id, $duration, $this->lessonRoster($lesson), $participants,
            fn (int $userId, int $minutes, bool $present) => $this->validate($lesson, $userId, $present));
    }

    /**
     * @param  array{0: array<string, int>, 1: array<string, int>}  $roster
     * @param  list<array<string, mixed>>  $participants
     * @param  callable(int, int, bool): void  $write
     * @return array{present: int, absent: int, pending: int}
     */
    private function run(string $column, int $subjectId, int $duration, array $roster, array $participants, callable $write): array
    {
        $rows = $this->aggregate($participants);
        $threshold = $this->settings->thresholdPercent();
        [$byEmail, $byName] = $roster;
        $stats = ['present' => 0, 'absent' => 0, 'pending' => 0];

        DB::transaction(function () use ($rows, $column, $subjectId, $duration, $threshold, $byEmail, $byName, $write, &$stats): void {
            foreach ($rows as $identity => $row) {
                $minutes = min($row['minutes'], $duration);
                $participant = LiveParticipant::query()->firstOrNew([$column => $subjectId, 'identity' => $identity]);
                $participant->fill([
                    'name' => $row['name'], 'email' => $row['email'], 'minutes' => $minutes,
                    'first_join_at' => $row['first'], 'last_leave_at' => $row['last'],
                ]);
                if (! $participant->exists) {
                    $participant->status = LiveParticipant::PENDING;
                }
                if ($participant->status === LiveParticipant::IGNORED) {
                    $participant->save();

                    continue;
                }
                if ($participant->matched_user_id === null) {
                    $userId = ($row['email'] !== null ? ($byEmail[$row['email']] ?? null) : null)
                        ?? ($row['email'] === null ? ($byName[$this->normalize((string) $row['name'])] ?? null) : null);
                    if ($userId !== null) {
                        $participant->matched_user_id = $userId;
                        $participant->status = LiveParticipant::MATCHED;
                    }
                }
                $participant->save();

                if ($participant->matched_user_id === null) {
                    $stats['pending']++;

                    continue;
                }
                $present = $minutes * 100 >= $threshold * $duration;
                $write($participant->matched_user_id, $minutes, $present);
                $stats[$present ? 'present' : 'absent']++;
            }
        });

        return $stats;
    }

    /** Rapprochement manuel : lie le participant à un inscrit et calcule sa présence. */
    public function resolve(LiveParticipant $participant, ?int $userId): void
    {
        if ($userId === null) {
            $participant->forceFill(['status' => LiveParticipant::IGNORED, 'matched_user_id' => null])->save();

            return;
        }
        $participant->forceFill(['status' => LiveParticipant::MATCHED, 'matched_user_id' => $userId])->save();
        $threshold = $this->settings->thresholdPercent();

        if ($participant->course_lesson_id !== null) {
            $lesson = $participant->lesson;
            $duration = max(1, (int) ($lesson->duration_minutes ?: CourseLesson::LIVE_DEFAULT_MINUTES));
            $minutes = min($participant->minutes, $duration);
            $this->validate($lesson, $userId, $minutes * 100 >= $threshold * $duration);

            return;
        }
        $session = $participant->session;
        $duration = max(1, (int) $session->starts_at->diffInMinutes($session->ends_at));
        $minutes = min($participant->minutes, $duration);
        $this->write($session, $userId, $minutes, $minutes * 100 >= $threshold * $duration);
    }

    /** Présent : la leçon est validée pour l'inscrit actif au cours (jamais retirée si absent). */
    private function validate(CourseLesson $lesson, int $userId, bool $present): void
    {
        if (! $present) {
            return;
        }
        $enrollment = CourseEnrollment::query()->where('course_id', $lesson->course_id)->where('user_id', $userId)
            ->where('status', CourseEnrollmentStatus::Active->value)->first();
        if ($enrollment !== null) {
            app(ProgressService::class)->markComplete($enrollment, $lesson);
        }
    }

    /** @return array{0: array<string, int>, 1: array<string, int>} */
    private function lessonRoster(CourseLesson $lesson): array
    {
        return $this->index(CourseEnrollment::query()
            ->where('course_enrollments.course_id', $lesson->course_id)
            ->where('course_enrollments.status', CourseEnrollmentStatus::Active->value)
            ->join('users', 'users.id', '=', 'course_enrollments.user_id')
            ->get(['users.id', 'users.name', 'users.email']));
    }

    private function write(CohortSession $session, int $userId, int $minutes, bool $present): void
    {
        $attendance = CohortAttendance::query()->firstOrNew(['cohort_session_id' => $session->id, 'user_id' => $userId]);
        if ($attendance->exists && $attendance->manual) {
            return; // saisie manuelle prioritaire
        }
        // Plusieurs lignes pour un même inscrit (deux identités) : on garde le cumul le plus élevé.
        $minutes = max($minutes, (int) $attendance->minutes);
        $attendance->fill(['minutes' => $minutes, 'present' => $present || $attendance->present, 'manual' => false])->save();
    }

    /**
     * @param  list<array<string, mixed>>  $participants
     * @return array<string, array{name: ?string, email: ?string, minutes: int, first: ?Carbon, last: ?Carbon}>
     */
    private function aggregate(array $participants): array
    {
        $rows = [];
        foreach ($participants as $p) {
            $email = isset($p['email']) && trim((string) $p['email']) !== '' ? Str::lower(trim((string) $p['email'])) : null;
            $name = isset($p['name']) ? trim((string) $p['name']) : null;
            $identity = $email ?? 'nom:'.$this->normalize((string) $name);
            if ($identity === 'nom:') {
                continue;
            }
            $join = ! empty($p['join_time']) ? Carbon::parse($p['join_time']) : null;
            $leave = ! empty($p['leave_time']) ? Carbon::parse($p['leave_time']) : null;
            $minutes = (int) ($p['minutes'] ?? 0);
            if ($minutes <= 0 && $join && $leave) {
                $minutes = (int) round($join->diffInSeconds($leave) / 60);
            }
            $row = $rows[$identity] ?? ['name' => $name, 'email' => $email, 'minutes' => 0, 'first' => null, 'last' => null];
            $row['minutes'] += max(0, $minutes);
            $row['first'] = $join && ($row['first'] === null || $join->lt($row['first'])) ? $join : $row['first'];
            $row['last'] = $leave && ($row['last'] === null || $leave->gt($row['last'])) ? $leave : $row['last'];
            $rows[$identity] = $row;
        }

        return $rows;
    }

    /** @return array{0: array<string, int>, 1: array<string, int>} e-mail → id, nom (unique) → id */
    private function roster(CohortSession $session): array
    {
        return $this->index(CohortEnrollment::query()
            ->where('cohort_enrollments.cohort_id', $session->cohort_id)
            ->where('cohort_enrollments.status', EnrollmentStatus::Active->value)
            ->join('users', 'users.id', '=', 'cohort_enrollments.user_id')
            ->get(['users.id', 'users.name', 'users.email']));
    }

    /**
     * @param  iterable<object>  $users
     * @return array{0: array<string, int>, 1: array<string, int>}
     */
    private function index(iterable $users): array
    {
        $byEmail = [];
        $names = [];
        foreach ($users as $u) {
            $byEmail[Str::lower((string) $u->email)] = (int) $u->id;
            $names[$this->normalize((string) $u->name)][] = (int) $u->id;
        }
        $byName = [];
        foreach ($names as $name => $ids) {
            if (count($ids) === 1) {
                $byName[$name] = $ids[0];
            }
        }

        return [$byEmail, $byName];
    }

    private function normalize(string $name): string
    {
        return Str::of(Str::ascii($name))->lower()->replaceMatches('/[^a-z0-9]+/', ' ')->trim()->toString();
    }
}
