<?php

use App\Core\Settings\SettingsRepository;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Hash;

it('refuse les données de démonstration en production tant que SEED_DEMO_DATA est éteint', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['prime.demo.enabled' => false]);

    expect(fn () => app(DemoSeeder::class)->setContainer(app())->__invoke())->toThrow(RuntimeException::class);
});

it('charge les données de démonstration une seule fois en ligne, sans mot de passe connu', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['prime.demo.enabled' => true, 'prime.demo.password' => null]);

    app(DemoSeeder::class)->setContainer(app())->__invoke();

    $admin = User::query()->where('email', 'admin@prime.test')->firstOrFail();
    expect(Hash::check(DemoSeeder::PASSWORD, $admin->password))->toBeFalse()
        ->and(app(SettingsRepository::class)->get('demo.seeded_at'))->not->toBeNull();

    $count = User::query()->count();
    app(DemoSeeder::class)->setContainer(app())->__invoke();
    expect(User::query()->count())->toBe($count);
});

it('applique le mot de passe DEMO_PASSWORD quand il est fourni', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['prime.demo.enabled' => true, 'prime.demo.password' => 'Un-Autre-Mot-2027!']);

    app(DemoSeeder::class)->setContainer(app())->__invoke();

    $user = User::query()->where('email', 'apprenant@prime.test')->firstOrFail();
    expect(Hash::check('Un-Autre-Mot-2027!', $user->password))->toBeTrue();
});
