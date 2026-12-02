<?php

use App\Models\Client;
use App\Models\DailyCost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('daily cost belongs to client relationship', function () {
    $client = Client::factory()->create(['nama' => 'Test Client']);
    $dailyCost = DailyCost::factory()->create(['client_id' => $client->id]);

    expect($dailyCost->client)->toBeInstanceOf(Client::class)
        ->and($dailyCost->client->id)->toBe($client->id)
        ->and($dailyCost->client->nama)->toBe('Test Client');
});

test('daily cost client relationship is nullable', function () {
    $dailyCost = DailyCost::factory()->create(['client_id' => null]);

    expect($dailyCost->client)->toBeNull();
});

test('client has many daily costs relationship', function () {
    $client = Client::factory()->create(['nama' => 'Test Client']);
    $cost1 = DailyCost::factory()->create(['client_id' => $client->id, 'uang_jalan' => 100000]);
    $cost2 = DailyCost::factory()->create(['client_id' => $client->id, 'uang_jalan' => 200000]);
    DailyCost::factory()->create(['client_id' => null, 'uang_jalan' => 50000]);

    $dailyCosts = $client->dailyCosts;

    expect($dailyCosts)->toHaveCount(2)
        ->and($dailyCosts->pluck('id'))->toContain($cost1->id)
        ->and($dailyCosts->pluck('id'))->toContain($cost2->id)
        ->and($dailyCosts->sum('uang_jalan'))->toBe(300000);
});

test('client daily costs relationship filters by client_id', function () {
    $clientA = Client::factory()->create(['nama' => 'Client A']);
    $clientB = Client::factory()->create(['nama' => 'Client B']);

    DailyCost::factory()->count(3)->create(['client_id' => $clientA->id]);
    DailyCost::factory()->count(2)->create(['client_id' => $clientB->id]);
    DailyCost::factory()->count(1)->create(['client_id' => null]);

    expect($clientA->dailyCosts->count())->toBe(3)
        ->and($clientB->dailyCosts->count())->toBe(2);
});

test('daily cost client relationship loads correctly with eager loading', function () {
    $client = Client::factory()->create(['nama' => 'Eager Load Client']);
    $dailyCost = DailyCost::factory()->create(['client_id' => $client->id]);

    $loaded = DailyCost::with('client')->find($dailyCost->id);

    expect($loaded->client)->toBeInstanceOf(Client::class)
        ->and($loaded->client->nama)->toBe('Eager Load Client');
});

test('client can create daily costs through relationship', function () {
    $client = Client::factory()->create(['nama' => 'Creator Client']);

    $dailyCost = $client->dailyCosts()->create([
        'tanggal' => now()->toDateString(),
        'no_plat' => 'B 1234',
        'no_surat_jalan' => 'SJ-TEST001',
        'uang_jalan' => 150000,
    ]);

    expect($dailyCost->client_id)->toBe($client->id)
        ->and($dailyCost->uang_jalan)->toBe(150000)
        ->and($client->fresh()->dailyCosts->count())->toBe(1);
});

test('daily cost client relationship works with extras total', function () {
    $client = Client::factory()->create(['nama' => 'Client With Extras']);
    $dailyCost = DailyCost::factory()->create(['client_id' => $client->id, 'uang_jalan' => 500000]);
    $dailyCost->extras()->create(['nama_biaya' => 'fuel', 'nominal' => 50000]);
    $dailyCost->extras()->create(['nama_biaya' => 'toll', 'nominal' => 30000]);

    expect($dailyCost->fresh()->total)->toBe(580000)
        ->and($dailyCost->client->id)->toBe($client->id);
});

test('client daily costs can be queried via relationship', function () {
    $client = Client::factory()->create();
    DailyCost::factory()->count(3)->create(['client_id' => $client->id]);
    DailyCost::factory()->count(2)->create(['client_id' => null]);

    $query = $client->dailyCosts()->where('uang_jalan', '>', 0)->count();

    expect($query)->toBe(3);
});
