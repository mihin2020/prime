<?php

use App\Core\Modules\ModuleRegistry;
use App\Core\Settings\SettingsRepository;
use App\Modules\Crm\Enums\QuoteStatus;
use App\Modules\Crm\Models\Opportunity;
use App\Modules\Crm\Models\Organization;
use App\Modules\Crm\Models\Quote;
use App\Modules\Crm\Notifications\QuoteDecided;
use App\Modules\Crm\Notifications\QuoteSent;
use App\Modules\Crm\Services\PipelineImporter;
use App\Modules\Crm\Services\QuotePdf;
use App\Modules\Crm\Services\QuoteService;
use App\Modules\Site\Models\QuoteRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;

function crmStaff(array $permissions = ['crm.lead.view', 'crm.quote.manage', 'cms.page.view', 'cms.page.manage'])
{
    $user = userWithRole('staff');
    $user->givePermissionTo($permissions);

    return $user;
}

function crmQuote(string $status = 'sent'): Quote
{
    $org = Organization::query()->create(['name' => 'Mutuelle test', 'email' => 'm@example.com']);
    $opp = Opportunity::query()->create(['organization_id' => $org->id, 'title' => 'Opportunité test', 'status' => 'quote_sent']);
    $quote = app(QuoteService::class)->create($org, $opp, [
        'title' => 'Formation', 'tax_rate_bp' => 1800,
        'lines' => [['description' => 'Jour de formation', 'quantity' => 2, 'unit_price' => 100000, 'discount_percent' => 10]],
    ]);
    if ($status === 'sent') {
        app(QuoteService::class)->markSent($quote);
    }

    return $quote->refresh();
}

function insertQuoteRequest(string $ref, string $org = 'Pharmacie Alpha'): int
{
    return DB::table('quote_requests')->insertGetId([
        'ulid' => (string) Str::ulid(), 'reference' => $ref, 'status' => 'new', 'organization_name' => $org,
        'organization_type' => 'health', 'location' => 'Ouagadougou', 'participants' => 5, 'sites' => 1,
        'contact_name' => 'Awa Sawadogo', 'contact_role' => 'Gérante', 'contact_phone' => '+22670000000', 'contact_email' => 'awa@example.com',
        'meeting_mode' => 'online', 'source' => 'site', 'created_at' => now(), 'updated_at' => now(),
    ]);
}

it('importe les demandes de devis dans le pipeline sans doublon', function () {
    expect(Schema::hasTable('quote_requests'))->toBeTrue();
    insertQuoteRequest('DEV-2027-AAAAAA');
    insertQuoteRequest('DEV-2027-BBBBBB');

    $this->artisan('crm:import-quote-requests')->assertSuccessful();
    $this->artisan('crm:import-quote-requests')->assertSuccessful();

    expect(Opportunity::query()->count())->toBe(2)
        ->and(Organization::query()->count())->toBe(1)
        ->and(app(PipelineImporter::class)->import())->toBe(0);
});

it('crée automatiquement l’opportunité à la réception d’une demande de devis', function () {
    QuoteRequest::query()->create([
        'organization_name' => 'Union Test', 'organization_type' => 'mutual', 'location' => 'Bobo', 'participants' => 10,
        'contact_name' => 'A B', 'contact_role' => 'DG', 'contact_phone' => '+22670000001', 'contact_email' => 'ab@example.com',
    ]);

    expect(Opportunity::query()->count())->toBe(1);
});

it('numérote les devis de façon continue', function () {
    $a = crmQuote('draft');
    $b = crmQuote('draft');
    $year = now()->format('Y');

    expect($a->number)->toBe("DEV-{$year}-0001")->and($b->number)->toBe("DEV-{$year}-0002")
        ->and($a->total_amount)->toBe(180000 + 32400)->and($a->subtotal_amount)->toBe(180000);
});

it('refuse un lien public de devis invalide ou de brouillon', function () {
    $this->get('/devis/'.str_repeat('a', 48))->assertNotFound();
    $draft = crmQuote('draft');
    $this->get('/devis/'.$draft->token)->assertNotFound();
    $this->get('/devis/trop-court')->assertNotFound();
});

it('affiche le devis envoyé via son lien public', function () {
    $quote = crmQuote();
    $this->get(route('devis.client', $quote->token))->assertOk()
        ->assertInertia(fn ($p) => $p->component('Public/DevisClient/Show')->where('quote.number', $quote->number)->where('decidable', true));
});

it('l’acceptation passe l’opportunité en gagné et prévient l’équipe', function () {
    Notification::fake();
    app(SettingsRepository::class)->set('email', 'equipe@example.com', 'contact');
    $quote = crmQuote();
    $this->post(route('devis.client.accept', $quote->token), ['name' => 'Jean Client'])->assertSessionHasErrors('consent');
    $this->post(route('devis.client.accept', $quote->token), ['name' => 'Jean Client', 'consent' => true])->assertSessionHas('success');

    $quote->refresh();
    expect($quote->status)->toBe(QuoteStatus::Accepted)->and($quote->decided_by_name)->toBe('Jean Client')->and($quote->decided_ip)->not->toBeNull()
        ->and(Opportunity::query()->first()->status->value)->toBe('won');
    Notification::assertSentOnDemandTimes(QuoteDecided::class, 1);

    // Une seconde acceptation est refusée.
    $this->post(route('devis.client.accept', $quote->token), ['name' => 'Jean Client', 'consent' => true])->assertSessionHas('error');
    Notification::assertSentOnDemandTimes(QuoteDecided::class, 1);
});

it('mène une demande du site jusqu’au devis accepté', function () {
    Notification::fake();
    insertQuoteRequest('DEV-2027-PARCOU');
    $ulid = DB::table('quote_requests')->value('ulid');
    $staff = crmStaff();

    $this->actingAs($staff)->get(route('admin.crm.quotes.prepare', $ulid))->assertRedirect();
    $opp = Opportunity::query()->firstOrFail();
    $this->actingAs($staff)->get(route('admin.crm.quotes.create', $opp))->assertOk()->assertInertia(fn ($p) => $p->component('Admin/Crm/QuoteForm')->has('defaults.lines', 1));
    $data = ['title' => 'Formation', 'valid_until' => now()->addMonth()->toDateString(), 'tax_rate_bp' => 1800,
        'lines' => [['description' => 'Journée', 'quantity' => 2, 'unit_price' => 0, 'discount_percent' => 0]]];
    $this->actingAs($staff)->post(route('admin.crm.quotes.store', $opp), $data)->assertRedirect();
    $quote = Quote::query()->firstOrFail();

    // Un devis à 0 FCFA ne part pas ; le brouillon est repris au lieu d'en créer un second.
    $this->actingAs($staff)->post(route('admin.crm.quotes.send', $quote), ['email' => 'awa@example.com'])->assertSessionHasErrors('email');
    $this->actingAs($staff)->get(route('admin.crm.quotes.prepare', $ulid))->assertRedirect(route('admin.crm.quotes.edit', $quote));
    $data['lines'][0]['unit_price'] = 150000;
    $this->actingAs($staff)->put(route('admin.crm.quotes.update', $quote), $data)->assertRedirect();
    $this->actingAs($staff)->post(route('admin.crm.quotes.send', $quote), ['email' => 'awa@example.com'])->assertSessionHas('success');
    expect(DB::table('quote_requests')->value('status'))->toBe('quote_sent');

    $this->get(route('devis.client.pdf', $quote->token))->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->post(route('devis.client.accept', $quote->token), ['name' => 'Awa Sawadogo', 'consent' => true])->assertSessionHas('success');
    expect(DB::table('quote_requests')->value('status'))->toBe('won')->and($quote->refresh()->total_amount)->toBe(354000);
});

it('le refus exige un motif et journalise', function () {
    $quote = crmQuote();
    $this->post(route('devis.client.refuse', $quote->token), [])->assertSessionHasErrors('reason');
    $this->post(route('devis.client.refuse', $quote->token), ['reason' => 'Budget insuffisant']);
    expect($quote->refresh()->status)->toBe(QuoteStatus::Refused)->and($quote->refusal_reason)->toBe('Budget insuffisant');
});

it('un devis expiré ne peut plus être accepté', function () {
    $quote = crmQuote();
    $quote->forceFill(['valid_until' => now()->subDay()->toDateString()])->save();
    $this->post(route('devis.client.accept', $quote->token), ['name' => 'X Y', 'consent' => true])->assertSessionHas('error');
    expect($quote->refresh()->status)->toBe(QuoteStatus::Sent);
});

it('envoie le devis par e-mail en file', function () {
    Notification::fake();
    $quote = crmQuote('draft');
    $this->actingAs(crmStaff())->post(route('admin.crm.quotes.send', $quote), ['email' => 'client@example.com'])->assertSessionHas('success');

    Notification::assertSentOnDemand(QuoteSent::class);
    expect($quote->refresh()->status)->toBe(QuoteStatus::Sent);
});

it('génère un PDF valide', function () {
    $quote = crmQuote();
    expect(str_starts_with(app(QuotePdf::class)->render($quote), '%PDF'))->toBeTrue();
    $this->actingAs(crmStaff())->get(route('admin.crm.quotes.pdf', $quote))->assertOk()->assertHeader('content-type', 'application/pdf');
});

it('réserve les devis au personnel autorisé', function () {
    $this->actingAs(userWithRole('student'))->get(route('admin.crm.quotes.index'))->assertForbidden();
    $this->actingAs(userWithRole('staff'))->get(route('admin.crm.quotes.index'))->assertForbidden();
    $this->actingAs(crmStaff())->get(route('admin.crm.quotes.index'))->assertOk()->assertInertia(fn ($p) => $p->component('Admin/Crm/Quotes'));
});

it('renvoie 404 quand le module est désactivé', function () {
    app(ModuleRegistry::class)->disable('crm');
    $this->actingAs(crmStaff())->get(route('admin.crm.quotes.index'))->assertNotFound();
});

it('pré-remplit le devis depuis une formule du module Offres', function () {
    DB::table('offer_formulas')->insert([
        'ulid' => (string) Str::ulid(), 'name' => 'Formule Officine', 'slug' => 'officine', 'pricing_mode' => 'per_participant',
        'price' => 25000, 'status' => 'published', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $lines = app(QuoteService::class)->linesFromFormula('officine', 4);
    expect($lines[0]['quantity'])->toBe(4)->and($lines[0]['unit_price'])->toBe(25000);
});
