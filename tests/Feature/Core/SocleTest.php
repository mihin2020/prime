<?php

use App\Core\Modules\ModuleRegistry;
use App\Models\User;

it('affiche la page d’accueil publique', function () {
    $this->get('/')->assertOk();
});

it('redirige chaque rôle vers son espace après connexion', function (string $role, string $route) {
    $user = userWithRole($role, ['password' => 'MotDePasse2027!']);

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'MotDePasse2027!'])
        ->assertRedirect(route($route));
})->with([
    ['super-admin', 'admin.dashboard'],
    ['instructor', 'formateur.dashboard'],
    ['organization', 'organisation.dashboard'],
    ['student', 'apprenant.dashboard'],
]);

it('refuse l’administration à un apprenant', function () {
    $this->actingAs(userWithRole('student'))->get(route('admin.dashboard'))->assertForbidden();
});

it('refuse le gestionnaire de modules à un membre du personnel sans permission', function () {
    $this->actingAs(userWithRole('staff'))->get(route('admin.modules.index'))->assertForbidden();
});

it('inscrit un nouvel utilisateur comme apprenant avec un mot de passe de 12 caractères', function () {
    $this->post(route('register.store'), [
        'first_name' => 'Awa', 'last_name' => 'Ouédraogo', 'email' => 'awa@example.com',
        'password' => 'court1', 'password_confirmation' => 'court1', 'terms' => '1',
    ])->assertSessionHasErrors('password');

    $this->post(route('register.store'), [
        'first_name' => 'Awa', 'last_name' => 'Ouédraogo', 'email' => 'awa@example.com',
        'password' => 'MotDePasse2027', 'password_confirmation' => 'MotDePasse2027', 'terms' => '1',
    ])->assertRedirect(route('verification.notice'));

    expect(User::where('email', 'awa@example.com')->first()->hasRole('student'))->toBeTrue();
});

it('exige la vérification de l’e-mail avant l’accès à un espace', function () {
    $user = userWithRole('student', ['email_verified_at' => null]);
    $this->actingAs($user)->get(route('apprenant.dashboard'))->assertRedirect(route('verification.notice'));
});

it('ne permet pas de désactiver un module inconnu', function () {
    expect(fn () => app(ModuleRegistry::class)->disable('inexistant'))->toThrow(RuntimeException::class);
});

it('retire du menu les liens d’un module désactivé', function () {
    $admin = userWithRole('super-admin');
    $this->actingAs($admin)->get(route('admin.dashboard'))->assertInertia(fn ($p) => $p->where('hiddenRoutes', []));

    app(ModuleRegistry::class)->disable('metier');
    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertInertia(fn ($p) => $p->where('hiddenRoutes', fn ($names) => collect($names)->contains('admin.metier.index') && ! collect($names)->contains('admin.dashboard')));
    $this->actingAs($admin)->get(route('admin.metier.index'))->assertNotFound();
});

it('affiche les formations publiées sur l’accueil', function () {
    $this->get('/')->assertOk()->assertInertia(fn ($p) => $p->has('feeds.courses'));
});
