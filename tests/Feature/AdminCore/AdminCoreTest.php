<?php

use App\Core\Modules\ModuleRegistry;
use App\Core\Settings\Setting;
use App\Models\User;
use App\Modules\Commerce\Services\CommerceSettings;
use App\Notifications\AccountCreated;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

function adminWith(string ...$permissions): User
{
    $u = userWithRole('staff');
    $u->givePermissionTo($permissions);

    return $u;
}

it('cache tous les écrans d’administration à un apprenant', function () {
    $student = userWithRole('student');
    foreach (['admin.users.index', 'admin.roles.index', 'admin.settings.index', 'admin.audit.index', 'admin.users.export'] as $name) {
        $this->actingAs($student)->get(route($name))->assertForbidden();
    }
});

it('refuse la connexion d’un compte suspendu et déconnecte une session ouverte', function () {
    $user = userWithRole('student');
    $user->forceFill(['status' => 'suspended'])->save();

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();

    $active = userWithRole('student');
    $this->actingAs($active)->get(route('apprenant.dashboard'))->assertOk();
    $active->forceFill(['status' => 'suspended'])->save();
    $r = $this->get(route('apprenant.dashboard'));
    $r->assertRedirect(route('login'));
    $this->assertGuest();
});

it('journalise connexions réussies et échouées', function () {
    $user = userWithRole('student');
    $this->post(route('login'), ['email' => $user->email, 'password' => 'mauvais']);
    $this->post(route('logout'));
    $this->post(route('login'), ['email' => $user->email, 'password' => 'password']);

    expect(Activity::query()->where('event', 'login_failed')->count())->toBe(1)
        ->and(Activity::query()->where('event', 'login')->count())->toBe(1);
});

it('empêche un admin de changer son propre rôle ou de se suspendre', function () {
    $admin = adminWith('core.user.manage', 'core.user.view');
    $this->actingAs($admin)->put(route('admin.users.role', $admin->ulid), ['role' => 'instructor'])->assertForbidden();
    $this->actingAs($admin)->post(route('admin.users.suspend', $admin->ulid))->assertForbidden();
    expect($admin->fresh()->hasRole('staff'))->toBeTrue();
});

it('protège les super-administrateurs', function () {
    $super = userWithRole('super-admin');
    $staff = adminWith('core.user.manage', 'core.user.view');
    $student = userWithRole('student');

    $this->actingAs($staff)->post(route('admin.users.suspend', $super->ulid))->assertForbidden();
    $this->actingAs($staff)->put(route('admin.users.role', $student->ulid), ['role' => 'super-admin'])->assertSessionHasErrors('role');
    $this->actingAs($staff)->post(route('admin.users.store'), ['last_name' => 'X', 'first_name' => 'Y', 'email' => 'x@example.com', 'role' => 'super-admin'])->assertSessionHasErrors('role');

    $this->actingAs($super)->put(route('admin.users.role', $student->ulid), ['role' => 'super-admin'])->assertRedirect();
    expect($student->fresh()->hasRole('super-admin'))->toBeTrue();
});

it('crée un formateur avec ses identifiants, le suspend, le déconnecte puis l’anonymise', function () {
    Notification::fake();
    $admin = adminWith('core.user.manage', 'core.user.view');
    $this->actingAs($admin)->post(route('admin.users.store'), ['last_name' => 'Traoré', 'first_name' => 'Moussa', 'email' => 'moussa@example.com', 'role' => 'instructor'])->assertRedirect();
    $user = User::query()->where('email', 'moussa@example.com')->firstOrFail();
    expect($user->hasRole('instructor'))->toBeTrue()->and($user->email_verified_at)->not->toBeNull()
        ->and($user->name)->toBe('Moussa Traoré')->and($user->must_change_password)->toBeTrue();
    Notification::assertSentTo($user, AccountCreated::class, fn (AccountCreated $n) => Hash::check($n->password, $user->password)
        && str_contains(implode(' ', $n->toMail($user)->introLines), $n->password));
    $this->actingAs($admin)->get(route('admin.instructors.index'))->assertOk()->assertInertia(fn ($p) => $p->where('instructors_only', true)->has('users.data', 1));

    $this->actingAs($admin)->post(route('admin.users.suspend', $user->ulid))->assertRedirect();
    expect($user->fresh()->status)->toBe('suspended');
    $this->actingAs($admin)->post(route('admin.users.reactivate', $user->ulid))->assertRedirect();
    $this->actingAs($admin)->post(route('admin.users.logout', $user->ulid))->assertRedirect();
    $this->actingAs($admin)->post(route('admin.users.anonymize', $user->ulid), ['confirm' => 'ANONYMISER'])->assertRedirect();
    $fresh = $user->fresh();
    expect($fresh->email)->toContain('anonyme.invalid')->and($fresh->name)->toBe('Utilisateur anonymisé')->and($fresh->status)->toBe('anonymized');
    expect(Activity::query()->whereIn('event', ['user_created', 'user_suspended', 'user_anonymized'])->count())->toBe(3);
});

it('oblige à remplacer le mot de passe provisoire à la première connexion', function () {
    $user = userWithRole('instructor', ['must_change_password' => true]);
    $this->actingAs($user)->get(route('formateur.dashboard'))->assertRedirect(route('password.first'));
    $this->actingAs($user)->get(route('password.first'))->assertOk()->assertInertia(fn ($p) => $p->component('Auth/FirstPassword'));
    $this->actingAs($user)->post(route('password.first.store'), ['password' => 'NouveauMotDePasse27', 'password_confirmation' => 'NouveauMotDePasse27'])->assertRedirect(route('formateur.dashboard'));
    expect($user->fresh()->must_change_password)->toBeFalse();
    $this->actingAs($user->fresh())->get(route('formateur.dashboard'))->assertOk();
});

it('renvoie de nouveaux identifiants', function () {
    Notification::fake();
    $user = userWithRole('instructor');
    $this->actingAs(adminWith('core.user.manage', 'core.user.view'))->post(route('admin.users.credentials', $user->ulid))->assertSessionHas('success');
    Notification::assertSentTo($user, AccountCreated::class);
    expect($user->fresh()->must_change_password)->toBeTrue();
});

it('change la langue du site et la garde sur le compte', function () {
    $user = userWithRole('student');
    $this->actingAs($user)->get(route('locale', 'en'))->assertRedirect()->assertCookie('locale', 'en');
    expect($user->fresh()->locale)->toBe('en');
    $this->actingAs($user->fresh())->get(route('profile.edit'))->assertInertia(fn ($p) => $p->where('locale', 'en'));
    $this->get('/langue/de')->assertNotFound();
});

it('filtre la liste des utilisateurs', function () {
    $admin = adminWith('core.user.view');
    userWithRole('student', ['name' => 'Awa Zongo']);
    userWithRole('student', ['name' => 'Ibrahim Sawadogo']);
    $this->actingAs($admin)->get(route('admin.users.index', ['q' => 'Zongo']))
        ->assertInertia(fn ($p) => $p->component('Admin/Utilisateurs/Index')->has('users.data', 1));
});

it('exporte les utilisateurs en CSV sans mot de passe ni jeton', function () {
    $admin = adminWith('core.user.view');
    $u = userWithRole('student', ['remember_token' => 'JETON-SECRET']);
    $csv = $this->actingAs($admin)->get(route('admin.users.export'))->assertOk()->streamedContent();
    expect($csv)->toContain($u->email)->not->toContain('JETON-SECRET')->not->toContain($u->password)->not->toContain('$2y$');
});

it('protège les rôles de base et le super-administrateur', function () {
    $admin = adminWith('core.role.manage');
    $this->actingAs($admin)->delete(route('admin.roles.destroy', Role::findByName('student')))->assertForbidden();
    $this->actingAs($admin)->put(route('admin.roles.update', Role::findByName('super-admin')), ['permissions' => []])->assertForbidden();

    $this->actingAs($admin)->post(route('admin.roles.store'), ['name' => 'comptable'])->assertRedirect();
    $role = Role::findByName('comptable');
    $this->actingAs($admin)->put(route('admin.roles.update', $role), ['permissions' => ['core.user.view']])->assertRedirect();
    expect($role->fresh()->hasPermissionTo('core.user.view'))->toBeTrue();
    $this->actingAs($admin)->put(route('admin.roles.update', $role), ['permissions' => ['inexistante.perm']])->assertSessionHasErrors();
    $this->actingAs($admin)->post(route('admin.roles.store'), ['name' => 'student'])->assertSessionHasErrors('name');
    $this->actingAs($admin)->delete(route('admin.roles.destroy', $role))->assertRedirect();
    expect(Role::query()->where('name', 'comptable')->exists())->toBeFalse();
});

it('ne renvoie jamais un secret de paramètre en clair', function () {
    Storage::fake('public');
    $admin = adminWith('core.setting.manage');
    $this->actingAs($admin)->put(route('admin.settings.update'), ['site_name' => 'PRIME RISE', 'ifu' => '00012345A', 'vat_rate' => 18])->assertRedirect();

    expect(app(CommerceSettings::class)->seller()['ifu'])->toBe('00012345A')->and(app(CommerceSettings::class)->taxRateBp())->toBe(1800);
    $this->actingAs($admin)->get(route('admin.settings.index'))->assertOk()
        ->assertInertia(fn ($p) => $p->where('values.site_name', 'PRIME RISE')->where('values.ifu', '00012345A')->missing('groups.mail'));
    expect(Activity::query()->where('event', 'settings_updated')->first()->properties['keys'])->toContain('site_name', 'ifu');
});

it('purifie un logo SVG et refuse un fichier piégé', function () {
    Storage::fake('public');
    $admin = adminWith('core.setting.manage');
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><script>alert(1)</script><rect width="10" height="10"/></svg>';
    $this->actingAs($admin)->put(route('admin.settings.update'), ['logo' => UploadedFile::fake()->createWithContent('logo.svg', $svg)])->assertRedirect();
    $path = Setting::query()->where('key', 'logo_path')->firstOrFail()->value['v'];
    $stored = Storage::disk('public')->get($path);
    expect($stored)->toContain('<rect')->not->toContain('script')->not->toContain('onload');

    $this->actingAs($admin)->put(route('admin.settings.update'), ['logo' => UploadedFile::fake()->createWithContent('x.png', 'pas une image')])->assertSessionHasErrors('logo');

    // Le logo choisi est servi partout, puis l'original revient sur demande.
    $this->get('/')->assertInertia(fn ($p) => $p->where('site.logo', '/storage/'.$path));
    $this->actingAs($admin)->put(route('admin.settings.update'), ['remove_logo' => true])->assertRedirect();
    $this->get('/')->assertInertia(fn ($p) => $p->where('site.logo', '/images/logo.png'));
});

it('limite le journal d’audit à la permission core.audit.view', function () {
    activity('auth')->event('login')->log('Connexion réussie');
    $this->actingAs(adminWith('core.user.view'))->get(route('admin.audit.index'))->assertForbidden();

    $auditor = adminWith('core.audit.view');
    $this->actingAs($auditor)->get(route('admin.audit.index', ['module' => 'auth']))->assertOk()
        ->assertInertia(fn ($p) => $p->component('Admin/Audit/Index')->has('logs.data', 1));
    expect($this->actingAs($auditor)->get(route('admin.audit.export'))->assertOk()->streamedContent())->toContain('Connexion réussie');
});

it('exige la confirmation du mot de passe pour activer la double authentification', function () {
    $user = userWithRole('student')->fresh();
    $this->actingAs($user)->postJson(route('two-factor.enable'))->assertStatus(423);
    expect($user->fresh()->two_factor_secret)->toBeNull();

    $this->actingAs($user)->post(route('password.confirm'), ['password' => 'password'])->assertRedirect();
    $this->postJson(route('two-factor.enable'))->assertOk();
    expect($user->fresh()->two_factor_secret)->not->toBeNull();

    $this->actingAs($user)->get(route('profile.edit'))->assertOk()
        ->assertInertia(fn ($p) => $p->component('Profile/Edit')->where('two_factor.enabled', true)->where('two_factor.confirmed', false));
});

it('met à jour le profil', function () {
    $user = userWithRole('student');
    $this->actingAs($user)->put(route('profile.update'), ['last_name' => 'Kaboré', 'first_name' => 'Awa', 'locale' => 'fr', 'phone' => '+226 70000000', 'country' => 'BF'])->assertSessionHasNoErrors();
    expect($user->fresh()->name)->toBe('Awa Kaboré');
});

it('affiche le tableau de bord enrichi', function () {
    $this->actingAs(userWithRole('staff'))->get(route('admin.dashboard'))->assertOk()
        ->assertInertia(fn ($p) => $p->component('Admin/Dashboard')->has('signups', 8)->has('sessions'));
});

it('répond 404 quand le module est désactivé', function () {
    app(ModuleRegistry::class)->disable('admin-core');
    $this->actingAs(adminWith('core.user.view'))->get(route('admin.users.index'))->assertNotFound();
    $this->actingAs(userWithRole('student'))->get(route('profile.edit'))->assertNotFound();
});
