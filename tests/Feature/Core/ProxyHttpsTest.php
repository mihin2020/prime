<?php

it('reconnaît le https transmis par le proxy de l’hébergeur', function () {
    $response = $this->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'prime.example.test', 'X-Forwarded-Port' => '443'])
        ->get('/login');

    $response->assertOk();
    expect(url('/login'))->toStartWith('https://');
});

it('expose la route de santé utilisée par Railway', function () {
    $this->get('/up')->assertOk();
});
