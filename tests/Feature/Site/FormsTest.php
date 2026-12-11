<?php

require_once __DIR__.'/helpers.php';

use App\Core\Settings\SettingsRepository;
use App\Modules\Site\Enums\QuoteStatus;
use App\Modules\Site\Models\ContactMessage;
use App\Modules\Site\Models\NewsletterSubscriber;
use App\Modules\Site\Models\QuoteRequest;
use App\Modules\Site\Notifications\ConfirmNewsletterSubscription;
use App\Modules\Site\Notifications\ContactMessageReceived;
use App\Modules\Site\Notifications\QuoteRequestReceived;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

function siteValidContact(): array
{
    return [
        'name' => 'Mariam Ouédraogo', 'email' => 'mariam@example.bf', 'phone' => '+226 70 00 00 00',
        'subject' => 'Question sur une formation', 'message' => 'Bonjour, quand démarre la prochaine cohorte PCMS ?', 'consent' => '1',
    ];
}

function siteValidQuote(array $overrides = []): array
{
    return array_merge([
        'organization_name' => 'Mutuelle sociale Wend-Panga', 'organization_type' => 'mutual', 'location' => 'Burkina Faso, Ouagadougou',
        'participants' => 9, 'sites' => 1, 'needs' => ['certificate', 'support'], 'objectives' => 'Faire agréer notre mutuelle.',
        'calendar_constraints' => 'Après 18 h', 'contact_name' => 'Salimata Traoré', 'contact_role' => 'Président(e) ou dirigeant(e)',
        'contact_phone' => '+226 66 00 00 00', 'contact_email' => 'salimata@example.bf', 'meeting_mode' => 'online',
        'meeting_at' => now('Africa/Ouagadougou')->addDays(2)->format('Y-m-d').' 09:30', 'consent' => '1',
    ], $overrides);
}

beforeEach(function () {
    app(SettingsRepository::class)->set('email', 'contact@prime-rise.test');
});

it('affiche la page contact', function () {
    $this->get(route('contact'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('Public/Contact')->has('subjects')->has('formGuard'));
});

it('enregistre un message de contact valide et notifie l’adresse du site', function () {
    Notification::fake();

    $this->post(route('contact.store'), siteAntiSpam(siteValidContact()))->assertSessionHasNoErrors()->assertRedirect(route('contact'));

    $message = ContactMessage::query()->sole();
    expect($message->email)->toBe('mariam@example.bf')->and($message->status->value)->toBe('new')->and($message->consented_at)->not->toBeNull();
    Notification::assertSentOnDemand(ContactMessageReceived::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'contact@prime-rise.test');
});

it('refuse un message de contact invalide', function () {
    $this->post(route('contact.store'), siteAntiSpam(['name' => '', 'email' => 'pas-un-email', 'subject' => 'Autre chose', 'message' => 'court']))
        ->assertSessionHasErrors(['name', 'email', 'subject', 'message', 'consent']);
    expect(ContactMessage::query()->count())->toBe(0);
});

it('rejette un envoi dont le champ piège est rempli', function () {
    Notification::fake();
    $this->post(route('contact.store'), array_merge(siteAntiSpam(siteValidContact()), ['website' => 'https://spam.example']))->assertSessionHasErrors('form');
    expect(ContactMessage::query()->count())->toBe(0);
    Notification::assertNothingSent();
});

it('rejette un envoi trop rapide ou sans jeton', function () {
    $this->post(route('contact.store'), array_merge(siteValidContact(), ['website' => '', '_t' => siteFormToken(1)]))->assertSessionHasErrors('form');
    $this->post(route('contact.store'), siteValidContact())->assertSessionHasErrors('form');
    expect(ContactMessage::query()->count())->toBe(0);
});

it('limite le nombre d’envois par minute', function () {
    for ($i = 0; $i < 6; $i++) {
        $this->post(route('contact.store'), siteValidContact());
    }
    $this->post(route('contact.store'), siteValidContact())->assertStatus(429);
});

it('enregistre une demande de devis valide en 4 étapes avec le statut nouveau', function () {
    Notification::fake();

    $this->post(route('devis.store'), siteAntiSpam(siteValidQuote()))->assertSessionHasNoErrors()->assertRedirect(route('devis.confirmation'));

    $quote = QuoteRequest::query()->sole();
    expect($quote->status)->toBe(QuoteStatus::New)
        ->and($quote->reference)->toStartWith('DEV-')
        ->and($quote->needs)->toBe(['certificate', 'support'])
        ->and($quote->meeting_at->setTimezone('Africa/Ouagadougou')->format('H:i'))->toBe('09:30');
    Notification::assertSentOnDemand(QuoteRequestReceived::class);

    $this->get(route('devis.confirmation'))->assertOk()->assertInertia(fn (Assert $page) => $page->component('Public/DevisConfirmation')->where('quote.reference', $quote->reference));
});

it('refuse une demande de devis invalide', function () {
    $this->post(route('devis.store'), siteAntiSpam(siteValidQuote([
        'organization_name' => '', 'organization_type' => 'inconnu', 'participants' => 0, 'needs' => [],
        'contact_email' => 'x', 'meeting_at' => now()->subDay()->format('Y-m-d H:i'), 'consent' => '',
    ])))->assertSessionHasErrors(['organization_name', 'organization_type', 'participants', 'needs', 'contact_email', 'meeting_at', 'consent']);
    expect(QuoteRequest::query()->count())->toBe(0);
});

it('rejette une demande de devis dont le champ piège est rempli', function () {
    $this->post(route('devis.store'), array_merge(siteAntiSpam(siteValidQuote()), ['website' => 'robot']))->assertSessionHasErrors('form');
    expect(QuoteRequest::query()->count())->toBe(0);
});

it('préremplit le devis depuis la query du module Offres', function () {
    $this->get('/devis?formula=formule-essentielle&items[]=atelier-accueil&items[]=visite-mystere&participants=12')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Public/Devis')
            ->where('prefill.formula_slug', 'formule-essentielle')
            ->where('prefill.items', ['atelier-accueil', 'visite-mystere'])
            ->where('prefill.participants', 12)
            ->where('prefill.needs', ['formula'])
            ->has('slots', 5));
});

it('ignore une query de préremplissage malformée', function () {
    $this->get('/devis?formula=<script>&items[]=../x&participants=-3')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('prefill.formula_slug', null)->where('prefill.items', [])->where('prefill.participants', null));
});

it('redirige la confirmation de devis sans demande en session', function () {
    $this->get(route('devis.confirmation'))->assertRedirect(route('devis'));
});

it('inscrit à la lettre avec double confirmation par e-mail', function () {
    Notification::fake();

    $this->post(route('newsletter.subscribe'), siteAntiSpam(['email' => 'Awa@Example.bf']))->assertSessionHasNoErrors()->assertRedirect();

    $subscriber = NewsletterSubscriber::query()->sole();
    expect($subscriber->email)->toBe('awa@example.bf')->and($subscriber->status->value)->toBe('pending')->and($subscriber->confirmed_at)->toBeNull();

    $url = null;
    Notification::assertSentOnDemand(ConfirmNewsletterSubscription::class, function (ConfirmNewsletterSubscription $n, $channels, $notifiable) use (&$url) {
        $url = $n->confirmUrl();

        return $notifiable->routes['mail'] === 'awa@example.bf';
    });

    // Lien non signé : refusé.
    $this->get(route('newsletter.confirm', $subscriber->ulid))->assertForbidden();
    expect($subscriber->fresh()->status->value)->toBe('pending');

    $this->get($url)->assertRedirect(route('home'));
    expect($subscriber->fresh()->status->value)->toBe('confirmed')->and($subscriber->fresh()->confirmed_at)->not->toBeNull();
});

it('refuse un lien de confirmation expiré', function () {
    $subscriber = NewsletterSubscriber::query()->create(['email' => 'x@example.bf', 'consented_at' => now()]);
    $url = URL::temporarySignedRoute('newsletter.confirm', now()->subMinute(), ['subscriber' => $subscriber->ulid]);
    $this->get($url)->assertForbidden();
});

it('refuse une inscription à la lettre invalide ou robotisée', function () {
    $this->post(route('newsletter.subscribe'), siteAntiSpam(['email' => 'pas-un-email']))->assertSessionHasErrorsIn('newsletter', 'email');
    $this->post(route('newsletter.subscribe'), array_merge(siteAntiSpam(['email' => 'robot@example.bf']), ['website' => 'x']))->assertSessionHasErrorsIn('newsletter', 'form');
    expect(NewsletterSubscriber::query()->count())->toBe(0);
});
