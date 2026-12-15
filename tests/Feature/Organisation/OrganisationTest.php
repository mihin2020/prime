<?php

use App\Core\Contracts\PurchasableResolver;
use App\Core\Events\OrderPaid;
use App\Core\Events\SeatAssigned;
use App\Core\Modules\ModuleRegistry;
use App\Models\User;
use App\Modules\Organisation\Models\Member;
use App\Modules\Organisation\Models\Organization;
use App\Modules\Organisation\Models\Seat;
use App\Modules\Organisation\Models\SeatRequest;
use App\Modules\Organisation\Notifications\MemberInvitation;
use App\Modules\Programmes\Database\Seeders\ProgrammesDemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

function makeOrg(string $name = 'Mutuelle A'): array
{
    $owner = userWithRole('organization');
    $org = Organization::query()->create(['owner_user_id' => $owner->id, 'name' => $name]);

    return [$owner, $org];
}

function activeMember(Organization $org, string $email): Member
{
    $user = userWithRole('student', ['email' => $email]);

    return Member::query()->create(['organization_id' => $org->id, 'user_id' => $user->id, 'name' => 'Collab '.$email, 'email' => $email, 'status' => 'active', 'joined_at' => now()]);
}

it('limite chaque organisation à ses propres collaborateurs', function () {
    [$ownerA, $orgA] = makeOrg('Mutuelle A');
    [, $orgB] = makeOrg('Mutuelle B');
    activeMember($orgA, 'a1@example.com');
    $foreign = activeMember($orgB, 'b1@example.com');

    $this->actingAs($ownerA)->get(route('organisation.members.index'))->assertOk()
        ->assertInertia(fn ($p) => $p->component('Organisation/Members')->has('members', 1)->where('members.0.email', 'a1@example.com'));
    $this->actingAs($ownerA)->delete(route('organisation.members.destroy', $foreign->ulid))->assertNotFound();
    $this->actingAs($ownerA)->post(route('organisation.members.resend', $foreign->ulid))->assertNotFound();
    expect(Member::query()->count())->toBe(2);

    $this->actingAs($ownerA)->getJson(route('organisation.summary'))->assertOk()
        ->assertJsonPath('organization.counts.members', 1)->assertJsonPath('organization.organization.name', 'Mutuelle A');
});

it('refuse un apprenant sur l’espace organisation', function () {
    $student = userWithRole('student');
    $this->actingAs($student)->get(route('organisation.members.index'))->assertForbidden();
    $this->actingAs($student)->getJson(route('organisation.summary'))->assertForbidden();
});

it('invite un collaborateur par lien signé et crée son compte apprenant', function () {
    Notification::fake();
    [$owner, $org] = makeOrg();
    $this->actingAs($owner)->post(route('organisation.members.store'), ['name' => 'Awa Zongo', 'email' => 'awa@example.com'])->assertSessionHas('success');
    Notification::assertSentOnDemand(MemberInvitation::class);

    $member = Member::query()->first();
    expect($member->status)->toBe('invited');
    auth()->logout();

    $this->get(route('organisation.invitation.show', $member->ulid))->assertForbidden();
    $url = MemberInvitation::url($member);
    $this->get($url)->assertOk()->assertInertia(fn ($p) => $p->component('Organisation/Invitation')->where('member.organization', $org->name));

    $this->post($url, ['name' => 'Awa Zongo', 'password' => 'MotDePasse-2027', 'password_confirmation' => 'MotDePasse-2027'])->assertRedirect(route('login'));
    $user = User::query()->where('email', 'awa@example.com')->first();
    expect($user)->not->toBeNull()->and($user->hasRole('student'))->toBeTrue()->and($user->email_verified_at)->not->toBeNull()
        ->and($member->refresh()->status)->toBe('active')->and($member->user_id)->toBe($user->id);
});

it('rejette un lien d’invitation dont la signature est falsifiée', function () {
    [, $org] = makeOrg();
    $member = Member::query()->create(['organization_id' => $org->id, 'name' => 'X', 'email' => 'x@example.com']);
    $this->get(URL::signedRoute('organisation.invitation.show', ['member' => $member->ulid]).'0')->assertForbidden();
});

it('importe un CSV ligne par ligne et rapporte les erreurs', function () {
    Notification::fake();
    [$owner, $org] = makeOrg();
    Member::query()->create(['organization_id' => $org->id, 'name' => 'Déjà là', 'email' => 'deja@example.com']);
    $csv = "nom;email;telephone\nAwa Zongo;awa@example.com;+22670000001\n;sans-nom@example.com;\nBoukary;pas-un-email;\nDéjà là;deja@example.com;\nIdrissa;idrissa@example.com;+22670000002\n";
    $file = UploadedFile::fake()->createWithContent('collaborateurs.csv', $csv);

    $this->actingAs($owner)->post(route('organisation.members.import'), ['file' => $file])->assertRedirect();

    expect(Member::query()->where('organization_id', $org->id)->count())->toBe(3);
    $this->actingAs($owner)->get(route('organisation.members.index'))->assertInertia(fn ($p) => $p->where('import_report.imported', 2)->has('import_report.errors', 3)
        ->where('import_report.errors.0.line', 3));
});

it('refuse un CSV de plus de 200 lignes', function () {
    Notification::fake();
    [$owner, $org] = makeOrg();
    $rows = collect(range(1, 201))->map(fn ($i) => "Personne {$i};p{$i}@example.com;")->implode("\n");
    $this->actingAs($owner)->post(route('organisation.members.import'), ['file' => UploadedFile::fake()->createWithContent('gros.csv', "nom;email;telephone\n".$rows)]);
    expect(Member::query()->where('organization_id', $org->id)->count())->toBe(0);
});

function openCohort(): ?string
{
    test()->seed(ProgrammesDemoSeeder::class);
    foreach (DB::table('cohorts')->where('status', 'open')->pluck('ulid') as $ulid) {
        if (app(PurchasableResolver::class)->find('cohort', $ulid)?->isPurchasable()) {
            return $ulid;
        }
    }

    return null;
}

it('prépare l’achat de groupe puis affecte les places sur OrderPaid, de façon idempotente', function () {
    $cohort = openCohort();
    expect($cohort)->not->toBeNull();
    [$owner, $org] = makeOrg();
    $m1 = activeMember($org, 'm1@example.com');
    $m2 = activeMember($org, 'm2@example.com');

    $payload = $this->actingAs($owner)->postJson(route('organisation.groups.store'), ['type' => 'cohort', 'ulid' => $cohort, 'members' => [$m1->ulid, $m2->ulid]])
        ->assertOk()->assertJsonPath('quantity', 2)->json();
    expect($payload['source'])->toStartWith('org:');

    Event::fake([SeatAssigned::class]);
    $item = ['type' => 'cohort', 'ulid' => $cohort, 'quantity' => 2, 'order_item_id' => 987, 'source' => $payload['source']];
    OrderPaid::dispatch(...[1, 'ORDER-ULID', $owner->id, [$item]]);
    OrderPaid::dispatch(...[1, 'ORDER-ULID', $owner->id, [$item]]);

    expect(Seat::query()->count())->toBe(2)->and(Seat::query()->where('status', 'assigned')->count())->toBe(2)
        ->and(SeatRequest::query()->first()->status)->toBe('fulfilled');
    Event::assertDispatchedTimes(SeatAssigned::class, 2);
    Event::assertDispatched(SeatAssigned::class, fn ($e) => $e->userId === $m1->user_id && $e->type === 'cohort' && $e->ulid === $cohort && $e->source === 'organisation');
});

it('ignore une commande payée par un autre utilisateur que le responsable', function () {
    $cohort = openCohort();
    [$owner, $org] = makeOrg();
    $m1 = activeMember($org, 'm1@example.com');
    $payload = $this->actingAs($owner)->postJson(route('organisation.groups.store'), ['type' => 'cohort', 'ulid' => $cohort, 'members' => [$m1->ulid]])->json();
    $intruder = userWithRole('organization');

    OrderPaid::dispatch(2, 'O2', $intruder->id, [['type' => 'cohort', 'ulid' => $cohort, 'quantity' => 1, 'order_item_id' => 55, 'source' => $payload['source']]]);
    expect(Seat::query()->count())->toBe(0);
});

it('n’autorise pas à choisir les collaborateurs d’une autre organisation', function () {
    $cohort = openCohort();
    [$owner] = makeOrg();
    [, $orgB] = makeOrg('B');
    $foreign = activeMember($orgB, 'z@example.com');
    $this->actingAs($owner)->postJson(route('organisation.groups.store'), ['type' => 'cohort', 'ulid' => $cohort, 'members' => [$foreign->ulid]])->assertStatus(422);
});

it('renvoie 404 quand le module est désactivé', function () {
    [$owner] = makeOrg();
    app(ModuleRegistry::class)->disable('organisation');
    $this->actingAs($owner)->get(route('organisation.members.index'))->assertNotFound();
});
