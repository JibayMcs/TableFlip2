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

test('the livewire update endpoint answers 419 to a real snapshot with a forged checksum', function () {
    // A hand-made snapshot has no memo.release and is refused by the release token before the
    // checksum is read: only a real snapshot from a rendered page exercises the checksum.
    $html = $this->get('/login')->assertOk()->getContent();
    preg_match_all('/wire:snapshot="([^"]+)"/', $html, $found);
    $snapshot = collect($found[1])
        ->map(fn (string $raw) => json_decode(html_entity_decode($raw, ENT_QUOTES), true))
        ->first(fn (array $snap) => ($snap['memo']['name'] ?? null) === 'auth.login');
    expect($snapshot)->not->toBeNull('the login snapshot is in the page');
    $snapshot['checksum'] = str_repeat('0', 64);

    config(['app.debug' => false]);

    $this->postJson(EndpointResolver::updatePath(), [
        'components' => [['snapshot' => json_encode($snapshot), 'updates' => [], 'calls' => []]],
    ], ['X-Livewire' => '1'])->assertStatus(419);
});
