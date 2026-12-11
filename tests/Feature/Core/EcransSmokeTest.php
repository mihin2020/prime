<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;

/**
 * Test de fumée : chaque écran GET sans paramètre des espaces s'ouvre
 * sans erreur serveur pour le rôle concerné, données de démonstration chargées.
 */
function ecransSansParametre(string $prefix): array
{
    return collect(RouteFacade::getRoutes()->getRoutes())
        ->filter(fn (Route $r) => in_array('GET', $r->methods(), true)
            && str_starts_with((string) $r->getName(), $prefix)
            && $r->parameterNames() === [])
        ->map(fn (Route $r) => $r->getName())
        ->values()
        ->all();
}

it('ouvre tous les écrans de chaque espace sans erreur', function (string $role, string $prefix) {
    $this->seed(DatabaseSeeder::class);
    $user = User::where('email', match ($role) {
        'super-admin' => 'admin@prime.test',
        'instructor' => 'formatrice@prime.test',
        'student' => 'apprenant@prime.test',
    })->firstOrFail();

    $routes = ecransSansParametre($prefix);
    expect($routes)->not->toBeEmpty();

    foreach ($routes as $name) {
        $t = microtime(true);
        $status = $this->actingAs($user)->get(route($name))->getStatusCode();
        if (getenv('SMOKE_TRACE')) {
            fwrite(STDERR, sprintf("%s %.2fs\n", $name, microtime(true) - $t));
        }
        expect($status)->toBeLessThan(400, "Écran {$name} : HTTP {$status}");
    }
})->with([
    ['super-admin', 'admin.'],
    ['instructor', 'formateur.'],
    ['student', 'apprenant.'],
]);
