<?php

use App\Core\Settings\SettingsRepository;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

function googleLoginOn(): void
{
    $s = app(SettingsRepository::class);
    $s->set('google_login_enabled', true, 'auth');
    $s->set('google_login_client_id', 'cid.apps.googleusercontent.com', 'auth');
    $s->set('google_login_client_secret', 'GOCSPX-secret', 'auth', true);
}

/** Simule le retour de Google : réponses du jeton et du profil, état et vérificateur déjà en session. */
function googleReturns(array $profile, string $from = 'login'): TestResponse
{
    Http::fake([
        'oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok'], 200),
        'openidconnect.googleapis.com/*' => Http::response($profile + ['email_verified' => true, 'sub' => 'g-123', 'email' => 'awa@example.test', 'given_name' => 'Awa', 'family_name' => 'Ouedraogo', 'name' => 'Awa Ouedraogo'], 200),
    ]);

    return test()->withSession(['google.state' => 'st4te', 'google.verifier' => 'v3rifier', 'google.from' => $from])
        ->get(route('google.callback', ['state' => 'st4te', 'code' => 'abc']));
}

it('masque le bouton et répond 404 tant que Google n’est pas configuré', function () {
    $this->get(route('login'))->assertOk()->assertInertia(fn ($p) => $p->where('google', false));
    $this->get(route('google.redirect'))->assertNotFound();
    $this->get(route('google.callback'))->assertNotFound();

    app(SettingsRepository::class)->set('google_login_enabled', true, 'auth'); // identifiants manquants
    $this->get(route('google.redirect'))->assertNotFound();
});

it('envoie vers Google avec état, PKCE et portée minimale', function () {
    googleLoginOn();
    $this->get(route('login'))->assertInertia(fn ($p) => $p->where('google', true));
    $this->get(route('register'))->assertInertia(fn ($p) => $p->where('google', true));

    $location = $this->get(route('google.redirect', ['depuis' => 'inscription']))->assertRedirect()->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $q);

    expect($location)->toStartWith('https://accounts.google.com/o/oauth2/v2/auth')
        ->and($q['scope'])->toBe('openid email profile')
        ->and($q['code_challenge_method'])->toBe('S256')
        ->and($q['redirect_uri'])->toBe(route('google.callback'))
        ->and($q['state'])->toBe(session('google.state'))
        ->and(session('google.from'))->toBe('register');
});

it('inscrit un nouvel apprenant avec son compte Google, e-mail déjà vérifié', function () {
    googleLoginOn();
    googleReturns([])->assertRedirect(route('apprenant.dashboard'));

    $user = User::query()->where('email', 'awa@example.test')->firstOrFail();
    expect($user->google_id)->toBe('g-123')->and($user->email_verified_at)->not->toBeNull()
        ->and($user->hasRole('student'))->toBeTrue()->and($user->first_name)->toBe('Awa')->and($user->last_name)->toBe('Ouedraogo');
    $this->assertAuthenticatedAs($user);
});

it('connecte un apprenant existant et lie son compte à Google', function () {
    googleLoginOn();
    $student = userWithRole('student', ['email' => 'awa@example.test']);

    googleReturns([])->assertRedirect(route('apprenant.dashboard'));

    expect($student->fresh()->google_id)->toBe('g-123');
    $this->assertAuthenticatedAs($student);
    expect(User::query()->count())->toBe(1);
});

it('retire le mot de passe d’un compte jamais vérifié lié par Google (compte pouvant être créé par un tiers)', function () {
    googleLoginOn();
    $squat = userWithRole('student', ['email' => 'awa@example.test', 'password' => 'MotDePasseDuPirate1!', 'email_verified_at' => null]);

    googleReturns([])->assertRedirect();

    $squat->refresh();
    expect($squat->email_verified_at)->not->toBeNull()->and(Hash::check('MotDePasseDuPirate1!', $squat->password))->toBeFalse();
});

it('refuse Google aux comptes du personnel, formateurs et organisations', function (string $role) {
    googleLoginOn();
    userWithRole($role, ['email' => 'awa@example.test']);

    googleReturns([])->assertRedirect(route('login'))->assertSessionHasErrors('email');
    $this->assertGuest();
})->with(['super-admin', 'staff', 'instructor', 'organization']);

it('refuse une adresse Google non vérifiée, un état falsifié et un refus de l’utilisateur', function () {
    googleLoginOn();
    googleReturns(['email_verified' => false])->assertRedirect(route('login'))->assertSessionHasErrors('email');
    expect(User::query()->count())->toBe(0);

    $this->withSession(['google.state' => 'st4te', 'google.verifier' => 'v', 'google.from' => 'register'])
        ->get(route('google.callback', ['state' => 'autre', 'code' => 'abc']))->assertRedirect(route('register'))->assertSessionHasErrors('email');
    $this->withSession(['google.state' => 'st4te', 'google.verifier' => 'v'])
        ->get(route('google.callback', ['error' => 'access_denied']))->assertRedirect(route('login'))->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('refuse un compte Google différent sur une adresse déjà liée', function () {
    googleLoginOn();
    $student = userWithRole('student', ['email' => 'awa@example.test']);
    $student->forceFill(['google_id' => 'autre-compte'])->save();

    googleReturns([])->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('passe par la double authentification quand l’apprenant l’a activée', function () {
    googleLoginOn();
    $student = userWithRole('student', ['email' => 'awa@example.test']);
    $student->forceFill(['two_factor_secret' => encrypt('SECRET'), 'two_factor_confirmed_at' => now()])->save();

    googleReturns([])->assertRedirect(route('two-factor.login'));
    $this->assertGuest();
});

it('permet de régler la connexion Google depuis les paramètres, secret chiffré et jamais renvoyé', function () {
    $admin = userWithRole('super-admin');
    $this->actingAs($admin)->put(route('admin.settings.update'), [
        'google_login_enabled' => 1, 'google_login_client_id' => 'cid.apps.googleusercontent.com', 'google_login_client_secret' => 'GOCSPX-secret',
    ])->assertSessionHasNoErrors();

    expect(app(SettingsRepository::class)->get('google_login_client_secret'))->toBe('GOCSPX-secret');
    $this->actingAs($admin)->get(route('admin.settings.index'))->assertInertia(fn ($p) => $p
        ->where('values.google_login_client_secret', '')->where('values.google_login_enabled', true)->where('google_redirect_uri', route('google.callback')));
    Auth::logout();
    $this->get(route('login'))->assertInertia(fn ($p) => $p->where('google', true));
});
