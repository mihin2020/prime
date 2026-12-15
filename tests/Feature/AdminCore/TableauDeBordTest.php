<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('affiche les chiffres clés, les graphiques et les listes du tableau de bord', function () {
    $admin = userWithRole('super-admin', ['first_name' => 'Aissata', 'last_name' => 'Belem']);
    userWithRole('student');

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertInertia(fn ($p) => $p
        ->component('Admin/Dashboard')
        ->where('hello.name', 'Aissata')
        ->has('kpis', 4)->where('kpis.0.key', 'learners')->where('kpis.0.value', 1)
        ->has('signups', 8)->has('revenue', 6)->has('members', 2)
        ->has('todo', 0));
});

it('liste ce qui attend une action et ajoute les pastilles du menu', function () {
    $admin = userWithRole('super-admin');
    DB::table('quote_requests')->insert([
        'ulid' => (string) Str::ulid(), 'reference' => 'DEV-1', 'status' => 'new', 'organization_name' => 'Mutuelle X', 'organization_type' => 'mutuelle', 'location' => 'Ouagadougou', 'contact_role' => 'Directrice',
        'participants' => 5, 'contact_name' => 'Awa', 'contact_phone' => '+22670000000', 'contact_email' => 'awa@example.test', 'created_at' => now(), 'updated_at' => now(),
    ]);

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertInertia(fn ($p) => $p
        ->has('todo', 1)->where('todo.0.key', 'quotes')->where('todo.0.count', 1)
        ->where('navBadges.quotes', 1));

    // les pastilles ne sont pas calculées hors de l'administration
    $this->actingAs($admin)->get(route('home'))->assertInertia(fn ($p) => $p->where('navBadges', []));
});

it('ne compare pas deux périodes trop petites (pas de pourcentage trompeur)', function () {
    $admin = userWithRole('super-admin');
    $this->actingAs($admin)->get(route('admin.dashboard'))->assertInertia(fn ($p) => $p->where('kpis.0.delta', null));
});
