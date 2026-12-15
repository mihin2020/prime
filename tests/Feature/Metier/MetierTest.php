<?php

use App\Core\Modules\ModuleRegistry;
use App\Models\User;
use App\Modules\Metier\Database\Seeders\MetierDemoSeeder;
use App\Modules\Metier\Enums\SurveyStatus;
use App\Modules\Metier\Enums\VisitStatus;
use App\Modules\Metier\Models\CharterDistribution;
use App\Modules\Metier\Models\CoachingProgram;
use App\Modules\Metier\Models\Diagnostic;
use App\Modules\Metier\Models\DiagnosticEvaluator;
use App\Modules\Metier\Models\DiagnosticResponse;
use App\Modules\Metier\Models\DiagnosticTemplate;
use App\Modules\Metier\Models\MysteryGrid;
use App\Modules\Metier\Models\MysteryVisit;
use App\Modules\Metier\Models\OnsiteSession;
use App\Modules\Metier\Models\Survey;
use App\Modules\Metier\Services\ScoreCalculator;
use App\Modules\Organisation\Models\Organization;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

beforeEach(fn () => $this->withoutVite());

function metierDimensions(): array
{
    return [
        ['key' => 'A', 'label' => 'Accueil', 'weight' => 2, 'criteria' => [['key' => 'a1', 'label' => 'a1'], ['key' => 'a2', 'label' => 'a2']]],
        ['key' => 'B', 'label' => 'Conseil', 'weight' => 1, 'criteria' => [['key' => 'b1', 'label' => 'b1']]],
    ];
}

function diagnosticFixture(array $attrs = []): Diagnostic
{
    $tpl = DiagnosticTemplate::query()->create(['name' => 'Pharmacie', 'dimensions' => metierDimensions(), 'open_questions' => ['Point fort ?']]);

    return Diagnostic::query()->create($attrs + ['template_id' => $tpl->id, 'title' => 'Diag', 'template_snapshot' => ['dimensions' => metierDimensions(), 'open_questions' => ['Point fort ?']]]);
}

function visitFixture(?User $evaluator = null, array $attrs = []): MysteryVisit
{
    $sections = [
        ['key' => 's1', 'label' => 'Accueil', 'weight' => 2, 'criteria' => [['key' => 'c1', 'label' => 'c1', 'weight' => 1], ['key' => 'c2', 'label' => 'c2', 'weight' => 3]]],
        ['key' => 's2', 'label' => 'Propreté', 'weight' => 1, 'criteria' => [['key' => 'c3', 'label' => 'c3', 'weight' => 1]]],
    ];
    $grid = MysteryGrid::query()->create(['name' => 'Grille', 'sections' => $sections]);

    return MysteryVisit::query()->create($attrs + ['grid_id' => $grid->id, 'site_name' => 'Pharmacie A', 'visit_date' => '2027-01-10', 'evaluator_id' => $evaluator?->id, 'status' => VisitStatus::Planned, 'grid_snapshot' => ['sections' => $sections]]);
}

it('calcule les scores pondérés du diagnostic 360° avec écart interne/externe', function () {
    $d = diagnosticFixture();
    $d->responses()->create(['kind' => 'internal', 'scores' => ['a1' => 4, 'a2' => 2, 'b1' => 5]]);
    $d->responses()->create(['kind' => 'external', 'scores' => ['a1' => 2, 'a2' => 2, 'b1' => 3]]);
    $r = ScoreCalculator::diagnostic($d->template_snapshot, $d->responses()->get());

    // Accueil : (3 + 2) / 2 = 2,5 ; Conseil : (5 + 3) / 2 = 4 ; global = (2 x 2,5 + 1 x 4) / 3 = 3
    expect($r['dimensions'][0]['all'])->toBe(2.5)->and($r['dimensions'][1]['all'])->toBe(4.0)->and($r['global'])->toBe(3.0)
        ->and($r['dimensions'][0]['gap'])->toBe(1.0);
    expect(ScoreCalculator::recommendations($r)[0])->toContain('Accueil');
});

it('calcule le score pondéré d’une visite mystère par section puis global', function () {
    $v = visitFixture();
    $r = ScoreCalculator::mystery($v->grid_snapshot['sections'], ['c1' => ['note' => 5], 'c2' => ['note' => 3], 'c3' => ['note' => 4]]);

    // s1 : (5x1 + 3x3) / 4 = 3,5 -> 70 % ; s2 : 80 % ; global : (2x70 + 1x80) / 3 = 73,33
    expect($r['sections'][0]['score'])->toBe(70.0)->and($r['sections'][1]['score'])->toBe(80.0)->and($r['global'])->toBe(73.33);
});

it('accepte une réponse 360° par lien signé, anonyme, une seule fois', function () {
    $d = diagnosticFixture();
    $ev = $d->evaluators()->create(['name' => 'Awa Traoré', 'kind' => 'external']);
    $url = URL::signedRoute('metier.evaluation.show', ['evaluator' => $ev->ulid]);

    $this->get($url)->assertOk()->assertInertia(fn ($p) => $p->component('Public/Metier/Evaluation')->where('kind', 'external'));
    $this->get(route('metier.evaluation.show', $ev))->assertForbidden();
    $this->get($url.'x')->assertForbidden();

    $post = URL::signedRoute('metier.evaluation.store', ['evaluator' => $ev->ulid]);
    $this->post($post, ['scores' => ['a1' => 4, 'a2' => 3]])->assertSessionHasErrors('scores.b1');
    $this->post($post, ['scores' => ['a1' => 4, 'a2' => 3, 'b1' => 5], 'answers' => ['Bon accueil']])->assertRedirect();
    $this->post($post, ['scores' => ['a1' => 1, 'a2' => 1, 'b1' => 1]])->assertStatus(409);

    expect(DiagnosticResponse::query()->count())->toBe(1)
        ->and(DiagnosticResponse::query()->first()->getAttributes())->not->toHaveKey('evaluator_id');
    expect(DiagnosticEvaluator::query()->first()->responded_at)->not->toBeNull();
    expect(json_encode(DiagnosticResponse::query()->first()->toArray()))->not->toContain('Awa');
});

it('garde les notes privées de coaching invisibles des autres', function () {
    $coach = userWithRole('staff');
    $other = userWithRole('staff');
    $coachee = userWithRole('student');
    foreach ([$coach, $other] as $u) {
        $u->givePermissionTo(['metier.coaching.view', 'metier.coaching.manage']);
    }
    $p = CoachingProgram::query()->create(['kind' => 'individual', 'title' => 'Parcours', 'coach_user_id' => $coach->id, 'coachee_user_id' => $coachee->id, 'planned_sessions' => 6]);
    $s = $p->sessions()->create(['held_on' => '2027-01-05', 'duration_min' => 60, 'coach_notes' => 'NOTE-COACH', 'coachee_notes' => 'NOTE-COACHEE']);

    $this->actingAs($coach)->get(route('admin.metier.coaching.show', $p))->assertOk()
        ->assertInertia(fn ($pg) => $pg->where('sessions.0.coach_notes', 'NOTE-COACH')->where('sessions.0.coachee_notes', null));
    $this->actingAs($other)->get(route('admin.metier.coaching.show', $p))->assertOk()
        ->assertInertia(fn ($pg) => $pg->where('sessions.0.coach_notes', null)->where('sessions.0.coachee_notes', null));
    $this->actingAs($coachee)->get(route('metier.coachee.index'))->assertOk()
        ->assertInertia(fn ($pg) => $pg->where('programs.0.sessions.0.coachee_notes', 'NOTE-COACHEE')->where('programs.0.sessions.0.coach_notes', null));

    // Un autre gestionnaire ne peut pas écraser les notes du coach.
    $this->actingAs($other)->put(route('admin.metier.coaching.sessions.update', $s), ['shared_summary' => 'Résumé'])->assertRedirect();
    expect($s->fresh()->coach_notes)->toBe('NOTE-COACH');
    $this->actingAs(userWithRole('student'))->put(route('metier.coachee.update', $s), ['coachee_notes' => 'x'])->assertForbidden();
});

it('ne montre jamais l’évaluateur au site visité (espace organisation)', function () {
    $owner = userWithRole('organization');
    $org = Organization::query()->create(['owner_user_id' => $owner->id, 'name' => 'Pharmacie A']);
    $evaluator = userWithRole('staff', ['name' => 'Secrète Évaluatrice']);
    $v = visitFixture($evaluator, ['organization_id' => $org->id, 'status' => VisitStatus::Submitted, 'score_global' => 80, 'section_scores' => []]);

    $res = $this->actingAs($owner)->get(route('organisation.metier.index'))->assertOk()->assertInertia(fn ($p) => $p->component('Organisation/Metier/Index')->has('visits', 1));
    expect($res->getContent())->not->toContain('Secrète');
    expect(json_encode($res->viewData('page')['props']))->not->toContain('Secrète');
});

it('refuse une photo dont le type réel est invalide et accepte un vrai JPG', function () {
    Storage::fake('local');
    $evaluator = userWithRole('staff');
    $v = visitFixture($evaluator);

    // Vrai fichier texte déguisé en JPG (le faux fichier de Laravel se fie au nom, pas au contenu).
    $path = tempnam(sys_get_temp_dir(), 'ph');
    file_put_contents($path, 'ceci est du texte, pas une image');
    $fake = new UploadedFile($path, 'preuve.jpg', 'image/jpeg', null, true);
    $this->actingAs($evaluator)->post(route('metier.visits.photos.store', $v), ['photo' => $fake, 'criterion_key' => 'c1'])->assertSessionHasErrors('photo');
    $big = UploadedFile::fake()->image('gros.png')->size(6000);
    $this->actingAs($evaluator)->post(route('metier.visits.photos.store', $v), ['photo' => $big])->assertSessionHasErrors('photo');
    expect($v->photos()->count())->toBe(0);

    $this->actingAs($evaluator)->post(route('metier.visits.photos.store', $v), ['photo' => UploadedFile::fake()->image('ok.jpg', 100, 100), 'criterion_key' => 'c1'])->assertSessionHasNoErrors();
    expect($v->photos()->count())->toBe(1);
    Storage::disk('local')->assertExists($v->photos()->first()->path);

    // Un autre membre du personnel sans droit de gestion n'accède pas à la saisie.
    $this->actingAs(userWithRole('staff'))->get(route('metier.visits.field', $v))->assertForbidden();
});

it('enregistre un brouillon puis soumet la visite avec score et rapport PDF sans évaluateur', function () {
    $evaluator = userWithRole('staff', ['name' => 'Agent Secret']);
    $evaluator->givePermissionTo('metier.mystery.view');
    $v = visitFixture($evaluator);

    $this->actingAs($evaluator)->put(route('metier.visits.save', $v), ['answers' => ['c1' => ['note' => 5, 'comment' => 'Très bien']]])->assertRedirect();
    expect($v->fresh()->status)->toBe(VisitStatus::Draft);
    $this->actingAs($evaluator)->post(route('metier.visits.submit', $v), ['answers' => ['c1' => ['note' => 5]]])->assertSessionHasErrors('answers');
    $this->actingAs($evaluator)->post(route('metier.visits.submit', $v), ['answers' => ['c1' => ['note' => 5], 'c2' => ['note' => 3], 'c3' => ['note' => 4]]])->assertRedirect();
    expect($v->fresh()->score_global)->toBe(73.33);

    $pdf = $this->actingAs($evaluator)->get(route('admin.metier.visits.pdf', $v))->assertOk();
    expect($pdf->getContent() ?: $pdf->getContent())->toStartWith('%PDF');
});

it('n’autorise qu’un envoi par lien d’enquête et garde l’anonymat', function () {
    $s = Survey::query()->create(['title' => 'Satisfaction', 'anonymous' => true, 'status' => SurveyStatus::Open, 'questions' => [
        ['key' => 'q1', 'type' => 'rating', 'label' => 'Accueil', 'required' => true], ['key' => 'q2', 'type' => 'choice', 'label' => 'Reco', 'options' => ['Oui', 'Non']],
    ]]);
    $inv = $s->invitations()->create(['label' => 'Patient 1']);
    $post = URL::signedRoute('metier.survey.store', ['invitation' => $inv->ulid]);

    $this->post($post, ['answers' => ['q1' => 9]])->assertSessionHasErrors('answers.q1');
    $this->post($post, ['answers' => ['q1' => 4, 'q2' => 'Oui']])->assertRedirect();
    $this->post($post, ['answers' => ['q1' => 5, 'q2' => 'Non']])->assertStatus(409);
    $this->post(route('metier.survey.store', $inv), ['answers' => ['q1' => 5]])->assertForbidden();

    expect($s->responses()->count())->toBe(1)->and($s->responses()->first()->invitation_id)->toBeNull();
    $this->get(URL::signedRoute('metier.survey.show', ['invitation' => $inv->ulid]))->assertInertia(fn ($p) => $p->where('state', 'used'));
});

it('compare avant/après et exporte en CSV', function () {
    $this->seed(MetierDemoSeeder::class);
    $after = Survey::query()->where('title', 'like', '%après%')->firstOrFail();
    $admin = userWithRole('super-admin');

    $this->actingAs($admin)->get(route('admin.metier.surveys.show', $after))->assertOk()
        ->assertInertia(fn ($p) => $p->where('results.count', 5)->where('comparison.0.before', 3.2)->where('comparison.0.after', 4.4)->where('comparison.0.delta', 1.2));
    $csv = $this->actingAs($admin)->get(route('admin.metier.surveys.export', $after))->assertOk();
    expect($csv->getContent())->toContain('Comment évaluez-vous l’accueil ?');
});

it('produit des PDF valides (diagnostic, émargement, attestation)', function () {
    $this->seed(MetierDemoSeeder::class);
    $admin = userWithRole('super-admin');
    $diag = Diagnostic::query()->firstOrFail();
    expect($this->actingAs($admin)->get(route('admin.metier.diagnostics.pdf', $diag))->assertOk()->getContent())->toStartWith('%PDF');

    $session = OnsiteSession::query()->firstOrFail();
    $this->actingAs($admin)->post(route('admin.metier.onsite.participants.store', $session), ['name' => 'Fatou Sawadogo', 'email' => 'fatou@test.bf'])->assertRedirect();
    $p = $session->participants()->first();
    $this->actingAs($admin)->get(route('admin.metier.onsite.certificate', $p))->assertNotFound();
    $this->actingAs($admin)->post(route('admin.metier.onsite.sign', $p))->assertRedirect();
    expect($p->fresh()->signed_at)->not->toBeNull();
    expect($this->actingAs($admin)->get(route('admin.metier.onsite.certificate', $p))->assertOk()->getContent())->toStartWith('%PDF');
    expect($this->actingAs($admin)->get(route('admin.metier.onsite.sheet', $session))->assertOk()->getContent())->toStartWith('%PDF');
});

it('enregistre un accusé de lecture horodaté, unique par personne', function () {
    $this->seed(MetierDemoSeeder::class);
    $dist = CharterDistribution::query()->firstOrFail();
    $this->get(URL::signedRoute('metier.charter.show', ['distribution' => $dist->ulid]))->assertOk()->assertInertia(fn ($p) => $p->component('Public/Metier/Charte')->where('acknowledged_count', 1));
    $post = URL::signedRoute('metier.charter.acknowledge', ['distribution' => $dist->ulid]);
    $this->post($post, ['name' => 'Issa', 'email' => 'issa@test.bf'])->assertSessionHasErrors('accept');
    $this->post($post, ['name' => 'Issa', 'email' => 'issa@test.bf', 'accept' => true])->assertRedirect();
    $this->post($post, ['name' => 'Issa', 'email' => 'ISSA@test.bf', 'accept' => true])->assertRedirect();
    expect($dist->acknowledgements()->count())->toBe(2);
});

it('limite l’espace organisation à ses propres données', function () {
    $mine = userWithRole('organization');
    $theirs = userWithRole('organization');
    $orgA = Organization::query()->create(['owner_user_id' => $mine->id, 'name' => 'A']);
    $orgB = Organization::query()->create(['owner_user_id' => $theirs->id, 'name' => 'B']);
    $dB = diagnosticFixture(['organization_id' => $orgB->id, 'status' => 'completed', 'completed_at' => now(), 'title' => 'Diagnostic de B']);
    diagnosticFixture(['organization_id' => $orgA->id, 'status' => 'completed', 'completed_at' => now(), 'title' => 'Diagnostic de A']);

    $this->actingAs($mine)->get(route('organisation.metier.index'))->assertOk()
        ->assertInertia(fn ($p) => $p->has('diagnostics', 1)->where('diagnostics.0.title', 'Diagnostic de A'));
    $this->actingAs($mine)->get(route('organisation.metier.diagnostic.pdf', $dB))->assertNotFound();
    $this->actingAs(userWithRole('student'))->get(route('organisation.metier.index'))->assertForbidden();
});

it('refuse l’administration à un apprenant et répond 404 si le module est désactivé', function () {
    $this->actingAs(userWithRole('student'))->get(route('admin.metier.index'))->assertForbidden();
    $this->actingAs(userWithRole('staff'))->get(route('admin.metier.index'))->assertForbidden();
    $this->actingAs(userWithRole('super-admin'))->get(route('admin.metier.index'))->assertOk();

    app(ModuleRegistry::class)->disable('metier');
    $this->actingAs(userWithRole('super-admin'))->get(route('admin.metier.index'))->assertNotFound();
    $ev = diagnosticFixture()->evaluators()->create(['name' => 'X', 'kind' => 'internal']);
    $this->get(URL::signedRoute('metier.evaluation.show', ['evaluator' => $ev->ulid]))->assertNotFound();
});
