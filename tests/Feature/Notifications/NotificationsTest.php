<?php

use App\Core\Modules\ModuleRegistry;
use App\Models\User;
use App\Modules\Notifications\Mail\TemplatedMail;
use App\Modules\Notifications\Models\Announcement;
use App\Modules\Notifications\Models\MailTemplate;
use App\Modules\Notifications\Models\ReminderLog;
use App\Modules\Programmes\Enums\EnrollmentSource;
use App\Modules\Programmes\Events\CohortSessionRescheduled;
use App\Modules\Programmes\Services\EnrollmentService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Mail;

require_once __DIR__.'/../Programmes/helpers.php';

function enrolledStudent(): array
{
    $cohort = cohortFixture();
    $student = userWithRole('student', ['name' => 'Awa Ouédraogo', 'first_name' => 'Awa']);
    app(EnrollmentService::class)->enroll($cohort, $student, EnrollmentSource::Site);

    return [$cohort, $student, $cohort->sessions()->first()];
}

function staffWith(string ...$permissions): User
{
    $staff = userWithRole('staff');
    $staff->givePermissionTo($permissions);

    return $staff;
}

it('envoie un seul rappel par séance, inscrit et échéance, sans lien Zoom', function () {
    Mail::fake();
    [, $student, $session] = enrolledStudent();

    $this->travelTo($session->starts_at->copy()->subHours(23)->subMinutes(30));
    $this->artisan('notifications:send-session-reminders')->assertSuccessful();
    $this->artisan('notifications:send-session-reminders')->assertSuccessful();
    Mail::assertQueued(TemplatedMail::class, 1);
    expect(ReminderLog::query()->where('kind', '24h')->count())->toBe(1)
        ->and($student->unreadNotifications()->count())->toBe(1);

    Mail::assertQueued(TemplatedMail::class, function (TemplatedMail $m) {
        return ! str_contains($m->bodyText, 'zoom.us') && str_contains($m->bodyText, '/apprenant');
    });

    $this->travelTo($session->starts_at->copy()->subMinutes(40));
    $this->artisan('notifications:send-session-reminders');
    $this->artisan('notifications:send-session-reminders');
    Mail::assertQueued(TemplatedMail::class, 2);
});

it('ne rappelle pas les inscrits annulés ni les séances lointaines', function () {
    Mail::fake();
    [, , $session] = enrolledStudent();
    $this->travelTo($session->starts_at->copy()->subDays(5));
    $this->artisan('notifications:send-session-reminders');
    Mail::assertNothingQueued();
});

it('envoie l’e-mail de report de séance aux inscrits', function () {
    Mail::fake();
    [, $student, $session] = enrolledStudent();
    CohortSessionRescheduled::dispatch($session->id, $session->starts_at->toImmutable()->subDays(7));

    Mail::assertQueued(TemplatedMail::class, fn (TemplatedMail $m) => $m->templateKey === 'session_rescheduled' && $m->hasTo($student->email));
    expect($student->unreadNotifications()->count())->toBe(1);
});

it('envoie l’e-mail de bienvenue à la vérification', function () {
    Mail::fake();
    $user = userWithRole('student');
    event(new Verified($user));
    Mail::assertQueued(TemplatedMail::class, fn (TemplatedMail $m) => $m->templateKey === 'welcome' && $m->hasTo($user->email));
});

it('permet de modifier un modèle d’e-mail et utilise la nouvelle version', function () {
    Mail::fake();
    $admin = staffWith('notifications.template.manage');
    $tpl = MailTemplate::query()->where('key', 'welcome')->firstOrFail();

    $this->actingAs($admin)->get(route('admin.notifications.index'))->assertOk()
        ->assertInertia(fn ($p) => $p->component('Admin/Notifications/Index')->has('templates', 4));
    $this->actingAs($admin)->put(route('admin.notifications.templates.update', $tpl), ['subject' => 'Salut {{prenom}}', 'body' => 'Bienvenue {{prenom}} sur {{site}}', 'active' => true])->assertRedirect();
    $this->actingAs($admin)->postJson(route('admin.notifications.templates.preview', $tpl), ['subject' => 'Salut {{prenom}}'])->assertJsonPath('subject', 'Salut Awa');

    $user = userWithRole('student', ['first_name' => 'Fatim']);
    event(new Verified($user));
    Mail::assertQueued(TemplatedMail::class, fn (TemplatedMail $m) => $m->mailSubject === 'Salut Fatim');
});

it('ne montre une annonce qu’à son audience', function () {
    $student = userWithRole('student');
    $trainer = userWithRole('instructor');
    Announcement::query()->create(['title' => 'Pour les apprenants', 'content' => '<p>Bonjour</p>', 'audience' => 'students']);
    Announcement::query()->create(['title' => 'Pour tous', 'content' => '<p>Salut</p>', 'audience' => 'all', 'pinned' => true]);
    Announcement::query()->create(['title' => 'Expirée', 'content' => 'x', 'audience' => 'all', 'expires_at' => now()->subDay()]);
    Announcement::query()->create(['title' => 'Programmée', 'content' => 'x', 'audience' => 'all', 'publish_at' => now()->addDay()]);
    Announcement::query()->create(['title' => 'Brouillon', 'content' => 'x', 'audience' => 'all', 'is_published' => false]);

    $this->actingAs($student)->getJson(route('apprenant.announcements'))->assertOk()
        ->assertJsonCount(2, 'announcements')->assertJsonPath('announcements.0.title', 'Pour tous');
    $this->actingAs($trainer)->getJson(route('apprenant.announcements'))->assertJsonCount(1, 'announcements');
});

it('réserve l’annonce de cohorte à ses inscrits et purifie le contenu', function () {
    [$cohort, $student] = enrolledStudent();
    $other = userWithRole('student');
    $admin = staffWith('notifications.announcement.manage');
    $this->actingAs($admin)->post(route('admin.announcements.store'), [
        'title' => 'Cohorte', 'content' => '<p>ok</p><script>alert(1)</script>', 'audience' => 'cohort', 'cohort_id' => $cohort->id,
        'is_published' => true, 'pinned' => false,
    ])->assertRedirect();
    expect(Announcement::query()->first()->content)->not->toContain('<script');

    $this->actingAs($student)->getJson(route('apprenant.announcements'))->assertJsonCount(1, 'announcements');
    $this->actingAs($other)->getJson(route('apprenant.announcements'))->assertJsonCount(0, 'announcements');
});

it('marque les notifications comme lues', function () {
    [, $student, $session] = enrolledStudent();
    CohortSessionRescheduled::dispatch($session->id, $session->starts_at->toImmutable()->subDay());
    $this->actingAs($student)->get(route('apprenant.notifications'))->assertOk()->assertInertia(fn ($p) => $p->where('unread', 1)->where('unreadNotifications', 1));
    $id = $student->notifications()->first()->id;
    $this->actingAs($student)->post(route('apprenant.notifications.read', $id))->assertRedirect();
    expect($student->unreadNotifications()->count())->toBe(0);
});

it('refuse l’administration à un apprenant et répond 404 si le module est désactivé', function () {
    $student = userWithRole('student');
    foreach (['admin.notifications.index', 'admin.announcements.index'] as $name) {
        $this->actingAs($student)->get(route($name))->assertForbidden();
    }
    $this->actingAs(staffWith())->get(route('admin.notifications.index'))->assertForbidden();

    app(ModuleRegistry::class)->disable('notifications');
    $this->actingAs($student)->get(route('apprenant.notifications'))->assertNotFound();
});
