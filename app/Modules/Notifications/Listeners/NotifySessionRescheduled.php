<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Listeners;

use App\Models\User;
use App\Modules\Notifications\Notifications\InternalNotification;
use App\Modules\Notifications\Services\MailService;
use App\Modules\Programmes\Events\CohortSessionRescheduled;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Informe les inscrits actifs du report d'une séance (COH-03, COH-12). */
class NotifySessionRescheduled
{
    public function __construct(private readonly MailService $mail) {}

    public function handle(CohortSessionRescheduled $event): void
    {
        $row = DB::table('cohort_sessions as s')
            ->join('cohorts as c', 'c.id', '=', 's.cohort_id')
            ->join('programmes as p', 'p.id', '=', 'c.programme_id')
            ->where('s.id', $event->sessionId)
            ->first(['s.cohort_id', 's.number', 's.title', 's.starts_at', 'c.name as cohort', 'p.title as programme']);
        if ($row === null) {
            return;
        }
        $new = Carbon::parse($row->starts_at, 'UTC')->locale('fr');
        $old = Carbon::instance($event->previousStartsAt)->locale('fr');
        $title = $row->title ?: 'Séance '.$row->number;
        $vars = [
            'programme' => $row->programme, 'cohorte' => $row->cohort, 'seance' => $title,
            'ancienne_date' => $old->translatedFormat('l j F Y \à H:i').' GMT',
            'date' => $new->translatedFormat('l j F Y'), 'heure' => $new->format('H:i'),
        ];

        $userIds = DB::table('cohort_enrollments')->where('cohort_id', $row->cohort_id)->where('status', 'active')->pluck('user_id');
        User::query()->whereIn('id', $userIds)->each(function (User $user) use ($vars, $title, $new): void {
            $this->mail->send($user, 'session_rescheduled', $vars);
            $user->notify(new InternalNotification('Séance reportée', $title.' : nouvelle date le '.$new->translatedFormat('j F Y').' à '.$new->format('H:i').' GMT', url('/apprenant/seances'), 'reschedule'));
        });
    }
}
