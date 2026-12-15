<?php

/*
 * Valeurs par défaut de la plateforme PRIME RISE ACADEMY (CDC §2.1, §13.4).
 * Elles sont surchargées par les paramètres saisis dans l'administration.
 */
return [
    'site_name' => 'PRIME RISE ACADEMY',
    'tagline' => 'Élever l’expertise africaine en protection sociale',
    'motto' => 'Former • Accompagner • Transformer',
    'phone' => '+226 66 37 94 84',
    'whatsapp' => '22666379484',
    'email' => 'aishabelem2022@gmail.com',
    'address' => 'Ouagadougou, Burkina Faso',
    'cities' => ['Ouagadougou', 'Bobo-Dioulasso'],
    'currency' => 'XOF',
    'timezone' => 'Africa/Ouagadougou',
    'active_home' => 'institutionnel',
    'socials' => [
        'facebook' => null,
        'linkedin' => null,
        'youtube' => null,
    ],
    // Données de démonstration en ligne (Railway) : désactivées par défaut.
    // SEED_DEMO_DATA=true les charge UNE seule fois au démarrage ; DEMO_PASSWORD fixe le mot de passe des comptes .test
    // (sans lui, un mot de passe aléatoire est posé et personne ne peut s'y connecter).
    'demo' => [
        'enabled' => (bool) env('SEED_DEMO_DATA', false),
        'password' => env('DEMO_PASSWORD'),
    ],
    'payment' => [
        'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET'),
        // Pilote simulé tant que l'agrégateur (CinetPay, PayDunya, FedaPay, Ligdicash…) n'est pas choisi (CDC §24, point 1).
        'default_driver' => env('PAYMENT_DRIVER', 'simulated'),
    ],
];
