<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\LiveClass\Http\Requests\ResolveParticipantRequest;
use App\Modules\LiveClass\Http\Requests\SettingsRequest;
use App\Modules\LiveClass\Models\LiveEvent;
use App\Modules\LiveClass\Models\LiveMeeting;
use App\Modules\LiveClass\Models\LiveParticipant;
use App\Modules\LiveClass\Services\AttendanceProcessor;
use App\Modules\LiveClass\Services\LiveSettings;
use App\Modules\LiveClass\Services\MeetingService;
use App\Modules\LiveClass\Services\RecordingSync;
use App\Modules\LiveClass\Services\VideoProviderRegistry;
use App\Modules\LiveClass\Services\ZoomWebhook;
use App\Modules\Programmes\Enums\EnrollmentStatus;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\CohortAttendance;
use App\Modules\Programmes\Models\CohortEnrollment;
use App\Modules\Programmes\Models\CohortSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Administration des classes en direct (LIVE-01 à LIVE-07). */
class AdminController extends Controller
{
    public function index(Request $request, LiveSettings $settings, VideoProviderRegistry $providers): Response
    {
        $cohorts = Cohort::query()->with('programme')->orderByDesc('starts_on')->limit(60)->get();
        $ids = $cohorts->modelKeys();
        $sessions = CohortSession::query()->whereIn('cohort_id', $ids)->counted();
        $total = (clone $sessions)->selectRaw('cohort_id, count(*) c')->groupBy('cohort_id')->pluck('c', 'cohort_id');
        $recorded = (clone $sessions)->whereNotNull('recording_url')->selectRaw('cohort_id, count(*) c')->groupBy('cohort_id')->pluck('c', 'cohort_id');
        $meetings = LiveMeeting::query()->join('cohort_sessions', 'cohort_sessions.id', '=', 'live_meetings.cohort_session_id')
            ->whereIn('cohort_sessions.cohort_id', $ids)->selectRaw('cohort_sessions.cohort_id as cid, count(*) c')->groupBy('cid')->pluck('c', 'cid');
        $attended = CohortAttendance::query()->join('cohort_sessions', 'cohort_sessions.id', '=', 'cohort_attendances.cohort_session_id')
            ->whereIn('cohort_sessions.cohort_id', $ids)->where('cohort_attendances.manual', false)
            ->selectRaw('cohort_sessions.cohort_id as cid, count(*) c')->groupBy('cid')->pluck('c', 'cid');

        $pending = LiveParticipant::query()->where('status', LiveParticipant::PENDING)->whereHas('session')->with('session.cohort')->latest('id')->limit(100)->get();
        $candidates = [];
        foreach ($pending->pluck('session.cohort')->unique('id') as $cohort) {
            $candidates[$cohort->ulid] = CohortEnrollment::query()->where('cohort_id', $cohort->id)
                ->where('status', EnrollmentStatus::Active->value)->with('user')->get()
                ->map(fn (CohortEnrollment $e) => ['ulid' => $e->user->ulid, 'name' => $e->user->name, 'email' => $e->user->email])
                ->sortBy('name')->values()->all();
        }

        $active = $providers->active();

        return Inertia::render('Admin/Live/Index', [
            'tab' => in_array($request->query('onglet'), ['cohortes', 'rapprochement', 'configuration', 'journal'], true) ? $request->query('onglet') : 'cohortes',
            'activeProvider' => ['key' => $active->key(), 'label' => $active->label()],
            'cohorts' => $cohorts->map(fn (Cohort $c) => [
                'ulid' => $c->ulid,
                'name' => $c->name,
                'programme' => $c->programme->title,
                'sessions' => (int) ($total[$c->id] ?? 0),
                'meetings' => (int) ($meetings[$c->id] ?? 0),
                'attendances' => (int) ($attended[$c->id] ?? 0),
                'recordings' => (int) ($recorded[$c->id] ?? 0),
            ])->values(),
            'pending' => $pending->map(fn (LiveParticipant $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'email' => $p->email,
                'minutes' => $p->minutes,
                'cohort' => $p->session->cohort->ulid,
                'cohort_name' => $p->session->cohort->name,
                'session' => 'Séance '.$p->session->number,
            ])->values(),
            'candidates' => $candidates,
            'events' => LiveEvent::query()->latest('id')->limit(50)->get(['id', 'provider', 'type', 'meeting_id', 'status', 'error', 'created_at'])
                ->map(fn (LiveEvent $e) => [...$e->only(['id', 'provider', 'type', 'meeting_id', 'status', 'error']), 'at' => $e->created_at?->toIso8601String()]),
            // Les secrets ne sont jamais renvoyés : seulement les 4 derniers caractères.
            'settings' => [
                'driver' => $settings->driver(),
                'zoom_account_id' => $settings->get('zoom_account_id'),
                'zoom_client_id' => $settings->get('zoom_client_id'),
                'zoom_client_secret_mask' => $settings->mask('zoom_client_secret'),
                'zoom_webhook_secret_mask' => $settings->mask('zoom_webhook_secret'),
                'google_client_id' => $settings->get('google_client_id'),
                'google_client_secret_mask' => $settings->mask('google_client_secret'),
                'google_refresh_token_mask' => $settings->mask('google_refresh_token'),
                'presence_threshold' => $settings->thresholdPercent(),
                'auto_create' => $settings->autoCreate(),
                'webhook_url' => route('liveclass.webhook'),
            ],
        ]);
    }

    public function settings(SettingsRequest $request, LiveSettings $settings): RedirectResponse
    {
        $data = $request->validated();
        $settings->set('driver', $data['driver']);
        $settings->set('presence_threshold', (int) $data['presence_threshold']);
        $settings->set('auto_create', (bool) $data['auto_create']);
        foreach (['zoom_account_id', 'zoom_client_id', 'google_client_id'] as $key) {
            $settings->set($key, trim((string) ($data[$key] ?? '')) ?: null);
        }
        foreach (['zoom_client_secret', 'zoom_webhook_secret', 'google_client_secret', 'google_refresh_token'] as $key) {
            if (trim((string) ($data[$key] ?? '')) !== '') { // champ vide = conserver la valeur actuelle
                $settings->set($key, trim((string) $data[$key]));
            }
        }
        activity('liveclass')->causedBy($request->user())->log('settings.updated');

        return back()->with('success', 'Configuration enregistrée.');
    }

    public function test(Request $request, VideoProviderRegistry $providers, LiveSettings $settings): RedirectResponse
    {
        $result = $providers->get($settings->driver())->testConnection();

        return $result['ok'] ? back()->with('success', $result['message']) : back()->withErrors(['test' => $result['message']]);
    }

    public function createMeetings(Cohort $cohort, MeetingService $meetings, Request $request): RedirectResponse
    {
        $r = $meetings->createForCohort($cohort);
        activity('liveclass')->causedBy($request->user())->performedOn($cohort)->log('meetings.created');

        return back()->with($r['failed'] > 0 ? 'error' : 'success', "{$r['created']} réunion(s) créée(s) ({$r['provider']}), {$r['skipped']} ignorée(s), {$r['failed']} en échec.");
    }

    public function syncRecordings(Cohort $cohort, RecordingSync $recordings): RedirectResponse
    {
        $n = 0;
        LiveMeeting::query()->with('session')->whereHas('session', fn ($q) => $q->where('cohort_id', $cohort->id)->where('ends_at', '<', now()))
            ->each(function (LiveMeeting $m) use ($recordings, &$n): void {
                $n += $recordings->sync($m) ? 1 : 0;
            });

        return back()->with('success', "{$n} enregistrement(s) synchronisé(s).");
    }

    public function recompute(CohortSession $session, ZoomWebhook $webhook): RedirectResponse
    {
        $meeting = LiveMeeting::query()->with('session')->where('cohort_session_id', $session->id)->first();
        if ($meeting === null) {
            return back()->withErrors(['session' => 'Aucune réunion pour cette séance.']);
        }
        try {
            $s = $webhook->processAttendance($meeting);
        } catch (\Throwable $e) {
            return back()->withErrors(['session' => 'Relevé impossible : '.$e->getMessage()]);
        }

        return back()->with('success', "Présence recalculée : {$s['present']} présent(s), {$s['absent']} absent(s), {$s['pending']} non rapproché(s).");
    }

    public function resolve(ResolveParticipantRequest $request, LiveParticipant $participant, AttendanceProcessor $attendance): RedirectResponse
    {
        $participant->load('session');
        $userId = null;
        if ($request->filled('user')) {
            $userId = User::query()->where('ulid', $request->string('user')->toString())->value('id');
            $enrolled = $userId !== null && CohortEnrollment::query()->where('cohort_id', $participant->session->cohort_id)
                ->where('user_id', $userId)->where('status', EnrollmentStatus::Active->value)->exists();
            abort_unless($enrolled, 422, 'Cet utilisateur n’est pas inscrit à la cohorte.');
        }
        $attendance->resolve($participant, $userId);

        return back()->with('success', $userId ? 'Participant rapproché.' : 'Participant ignoré.');
    }
}
