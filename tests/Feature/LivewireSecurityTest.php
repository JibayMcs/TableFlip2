<?php

use App\Livewire\Auth\Login;
use Livewire\Livewire;
use Livewire\Mechanisms\HandleRequests\EndpointResolver;

// Non-régression de la mise à jour de sécurité livewire/livewire : le composant de login
// se rend, le front bundlé est servi, et l'endpoint d'update Livewire refuse une requête
// qui n'est pas Livewire ou dont le snapshot est corrompu (checksum invalide).
// Le CSRF est court-circuité par le framework en test : il n'est pas couvert ici.

$corruptPayload = [
    'components' => [[
        'snapshot' => '{"data":[],"memo":{"id":"x","name":"auth.login"},"checksum":"invalid"}',
        'updates' => [],
        'calls' => [['path' => '', 'method' => '__dispatch', 'params' => []]],
    ]],
];

test('the login component renders', function () {
    Livewire::test(Login::class)
        ->assertStatus(200)
        ->assertSee('Host');
});

test('the login page serves the bundled livewire front', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('wire:id', false);
});

test('the livewire update endpoint ignores a request without the livewire header', function () use ($corruptPayload) {
    $this->postJson(EndpointResolver::updatePath(), $corruptPayload)
        ->assertNotFound();
});

test('the livewire update endpoint refuses a snapshot with an invalid checksum', function () use ($corruptPayload) {
    $this->postJson(EndpointResolver::updatePath(), $corruptPayload, ['X-Livewire' => '1'])
        ->assertStatus(419);
});
