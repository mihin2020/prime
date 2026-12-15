<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Core\Settings\SettingsRepository;
use App\Models\User;
use App\Modules\Notifications\Models\ReminderLog;
use App\Modules\Notifications\Notifications\InternalNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rappels de séance 24 h et 1 h avant (COH-12). Une seule fois par séance, inscrit et échéance
 * (index unique de reminder_logs). Le lien de visioconférence n'est jamais transmis.
 */
class SessionReminders
{
    public function __construct(private readonly MailService $mail) {}

    /** @return int nombre de rappels envoyés */
    public function run(): int
    {
        if (! Schema::hasTable('cohort_sessions') || ! Schema::hasTable('cohort_enrollments')) {
            return 0;
        }

        return $this->window('24h', now()->addHours(23), now()->addHours(24))
            + $this->window('1h', now(), now()->addHour());
    }

    private function window(string $kind, \DateTimeInterface $from, \DateTimeInterface $to): int
    {
        $rows = DB::table('cohort_sessions as s')
            ->join('cohort_enrollments as e', 'e.cohort_id', '=', 's.cohort_id')
            ->join('cohorts as c', 'c.id', '=', 's.cohort_id')
            ->join('programmes as p', 'p.id', '=', 'c.programme_id')
            ->whereNull('c.deleted_at')
            ->where('s.status', 'scheduled')
            ->where('e.status', 'active')
            ->where('s.starts_at', '>', $from)
            ->where('s.starts_at', '<=', $to)
            ->get(['s.id as session_id', 's.number', 's.title as session_title', 's.starts_at', 'e.user_id', 'c.name as cohort', 'p.title as programme']);

        $sent = 0;
        foreach ($rows as $row) {
            try {
                ReminderLog::query()->create(['cohort_session_id' => $row->session_id, 'user_id' => $row->user_id, 'kind' => $kind, 'sent_at' => now()]);
            } catch (UniqueConstraintViolationException) {
                continue;
            }
            $user = User::query()->find($row->user_id);
            if ($user === null) {
                continue;
            }
            $start = Carbon::parse($row->starts_at, 'UTC');
            $title = $row->session_title ?: 'Séance '.$row->number;
            $vars = [
                'programme' => $row->programme, 'cohorte' => $row->cohort, 'seance' => $title,
                'date' => $start->locale('fr')->translatedFormat('l j F Y'), 'heure' => $start->format('H:i'),
                'lien_whatsapp' => $this->whatsapp($user),
            ];
            $this->mail->send($user, $kind === '24h' ? 'session_reminder_24h' : 'session_reminder_1h', $vars);
            $user->notify(new InternalNotification(
                $kind === '24h' ? 'Séance demain' : 'Séance dans une heure',
                $title.' · '.$row->programme.' · '.$vars['heure'].' GMT',
                url('/apprenant/seances'),
                'reminder',
            ));
            $sent++;
        }

        return $sent;
    }

    /** Lien wa.me cliquable de l'académie, si le numéro est connu (aucun envoi automatique WhatsApp). */
    private function whatsapp(User $user): string
    {
        $digits = preg_replace('/\D+/', '', (string) app(SettingsRepository::class)->get('whatsapp'));

        return $digits ? 'Une question ? Écrivez-nous sur WhatsApp : https://wa.me/'.$digits : '';
    }
}
