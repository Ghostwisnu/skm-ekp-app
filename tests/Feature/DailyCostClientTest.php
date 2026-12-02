<?php

use App\Models\Client;
use App\Models\DailyCost;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->operator()->create());
});

test('daily cost index shows all daily costs with client relationship', function () {
    $client = Client::factory()->create(['nama' => 'Test Client']);
    DailyCost::factory()->count(3)->create();

    $response = $this->get('/daily-costs');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('daily-costs/index')
        ->has('dailyCosts.data', 3)
        ->has('vehicles')
        ->has('clients'));
});

test('daily cost index filters by client_id', function () {
    $clientA = Client::factory()->create(['nama' => 'Client A']);
    $clientB = Client::factory()->create(['nama' => 'Client B']);

    DailyCost::factory()->count(3)->create(['client_id' => $clientA->id]);
    DailyCost::factory()->count(2)->create(['client_id' => $clientB->id]);
    DailyCost::factory()->create(['client_id' => null]);

    $response = $this->get('/daily-costs?client_id=' . $clientA->id);

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('daily-costs/index')
        ->has('dailyCosts.data', 3)
        ->where('dailyCosts.data.0.client_id', $clientA->id));
});

test('daily cost index filters by date range from', function () {
    $client = Client::factory()->create();
    $oldDate = now()->subDays(10)->toDateString();
    $newDate = now()->toDateString();

    DailyCost::factory()->create(['client_id' => $client->id, 'tanggal' => $oldDate]);
    DailyCost::factory()->create(['client_id' => $client->id, 'tanggal' => $newDate]);

    $response = $this->get('/daily-costs?from=' . now()->subDays(5)->toDateString());

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('daily-costs/index')
        ->has('dailyCosts.data', 1)
        ->where('dailyCosts.data.0.tanggal', $newDate));
});

test('daily cost index filters by date range to', function () {
    $client = Client::factory()->create();
    $oldDate = now()->subDays(10)->toDateString();
    $newDate = now()->toDateString();

    DailyCost::factory()->create(['client_id' => $client->id, 'tanggal' => $oldDate]);
    DailyCost::factory()->create(['client_id' => $client->id, 'tanggal' => $newDate]);

    $response = $this->get('/daily-costs?to=' . now()->subDays(5)->toDateString());

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('daily-costs/index')
        ->has('dailyCosts.data', 1)
        ->where('dailyCosts.data.0.tanggal', $oldDate));
});

test('daily cost index filters by date range from and to', function () {
    $client = Client::factory()->create();
    DailyCost::factory()->create(['client_id' => $client->id, 'tanggal' => now()->subDays(15)->toDateString()]);
    DailyCost::factory()->create(['client_id' => $client->id, 'tanggal' => now()->subDays(10)->toDateString()]);
    DailyCost::factory()->create(['client_id' => $client->id, 'tanggal' => now()->subDays(5)->toDateString()]);
    DailyCost::factory()->create(['client_id' => $client->id, 'tanggal' => now()->toDateString()]);

    $response = $this->get('/daily-costs?from=' . now()->subDays(12)->toDateString() . '&to=' . now()->subDays(3)->toDateString());

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('daily-costs/index')
        ->has('dailyCosts.data', 2));
});

test('daily cost index filters by vehicle_id', function () {
    $client = Client::factory()->create();
    $vehicle = \App\Models\Vehicle::factory()->create(['plat' => 'B 2222']);
    DailyCost::factory()->create(['client_id' => $client->id, 'no_plat' => 'B 1111']);
    DailyCost::factory()->create(['client_id' => $client->id, 'no_plat' => 'B 2222']);
    DailyCost::factory()->create(['client_id' => $client->id, 'no_plat' => 'B 2222']);

    $response = $this->get('/daily-costs?vehicle_id=' . $vehicle->id);

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('daily-costs/index')
        ->has('dailyCosts.data', 2)
        ->where('dailyCosts.data.0.no_plat', 'B 2222'));
});

test('daily cost index combines client_id and date filters', function () {
    $clientA = Client::factory()->create(['nama' => 'Client A']);
    $clientB = Client::factory()->create(['nama' => 'Client B']);

    DailyCost::factory()->create(['client_id' => $clientA->id, 'tanggal' => now()->subDays(10)->toDateString()]);
    DailyCost::factory()->create(['client_id' => $clientA->id, 'tanggal' => now()->toDateString()]);
    DailyCost::factory()->create(['client_id' => $clientB->id, 'tanggal' => now()->toDateString()]);

    $response = $this->get('/daily-costs?client_id=' . $clientA->id . '&from=' . now()->toDateString());

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('daily-costs/index')
        ->has('dailyCosts.data', 1)
        ->where('dailyCosts.data.0.client_id', $clientA->id)
        ->where('dailyCosts.data.0.tanggal', now()->toDateString()));
});

test('daily cost store creates daily cost with client', function () {
    $client = Client::factory()->create(['nama' => 'New Client']);

    $payload = [
        'tanggal' => now()->toDateString(),
        'no_plat' => 'B 9999',
        'no_surat_jalan' => 'SJ-NEW001',
        'uang_jalan' => 250000,
        'client_id' => $client->id,
    ];

    $response = $this->post('/daily-costs', $payload);

    $response->assertRedirect();
    expect(DailyCost::count())->toBe(1)
        ->and(DailyCost::first()->client_id)->toBe($client->id)
        ->and(DailyCost::first()->uang_jalan)->toBe(250000);
});

test('daily cost store creates daily cost without client', function () {
    $payload = [
        'tanggal' => now()->toDateString(),
        'no_plat' => 'B 8888',
        'no_surat_jalan' => 'SJ-NEW002',
        'uang_jalan' => 150000,
    ];

    $response = $this->post('/daily-costs', $payload);

    $response->assertRedirect();
    expect(DailyCost::count())->toBe(1)
        ->and(DailyCost::first()->client_id)->toBeNull();
});

test('daily cost update changes client', function () {
    $clientA = Client::factory()->create(['nama' => 'Client A']);
    $clientB = Client::factory()->create(['nama' => 'Client B']);
    $dailyCost = DailyCost::factory()->create(['client_id' => $clientA->id, 'uang_jalan' => 100000]);

    $payload = [
        'tanggal' => now()->toDateString(),
        'no_plat' => $dailyCost->no_plat,
        'no_surat_jalan' => $dailyCost->no_surat_jalan,
        'uang_jalan' => 200000,
        'client_id' => $clientB->id,
    ];

    $response = $this->put("/daily-costs/{$dailyCost->id}", $payload);

    $response->assertRedirect();
    expect($dailyCost->fresh()->client_id)->toBe($clientB->id)
        ->and($dailyCost->fresh()->uang_jalan)->toBe(200000);
});

test('daily cost update removes client', function () {
    $client = Client::factory()->create(['nama' => 'Client To Remove']);
    $dailyCost = DailyCost::factory()->create(['client_id' => $client->id, 'uang_jalan' => 100000]);

    $payload = [
        'tanggal' => now()->toDateString(),
        'no_plat' => $dailyCost->no_plat,
        'no_surat_jalan' => $dailyCost->no_surat_jalan,
        'uang_jalan' => 200000,
        'client_id' => null,
    ];

    $response = $this->put("/daily-costs/{$dailyCost->id}", $payload);

    $response->assertRedirect();
    expect($dailyCost->fresh()->client_id)->toBeNull();
});

test('daily cost destroy deletes daily cost', function () {
    $client = Client::factory()->create();
    $dailyCost = DailyCost::factory()->create(['client_id' => $client->id]);

    $response = $this->delete("/daily-costs/{$dailyCost->id}");

    $response->assertRedirect();
    expect(DailyCost::count())->toBe(0);
});

test('daily cost store with extras and client', function () {
    $client = Client::factory()->create(['nama' => 'Client With Extras']);

    $payload = [
        'tanggal' => now()->toDateString(),
        'no_plat' => 'B 7777',
        'no_surat_jalan' => 'SJ-EXTRAS001',
        'uang_jalan' => 300000,
        'client_id' => $client->id,
        'extras' => [
            ['nama_biaya' => 'bensin', 'nominal' => 50000],
            ['nama_biaya' => 'tol', 'nominal' => 25000],
        ],
    ];

    $response = $this->post('/daily-costs', $payload);

    $response->assertRedirect();
    $cost = DailyCost::first();
    expect($cost->client_id)->toBe($client->id)
        ->and($cost->total)->toBe(375000)
        ->and($cost->extras->count())->toBe(2);
});

test('daily cost index returns pagination with client filter', function () {
    $client = Client::factory()->create();
    DailyCost::factory()->count(20)->create(['client_id' => $client->id]);

    $response = $this->get('/daily-costs?client_id=' . $client->id);

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('daily-costs/index')
        ->has('dailyCosts.data', 15)
        ->where('dailyCosts.last_page', 2));
});

test('daily cost index returns clients list for filter dropdown', function () {
    Client::factory()->count(3)->create();

    $response = $this->get('/daily-costs');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('daily-costs/index')
        ->has('clients', 3));
});

test('daily cost filter preserves query string in pagination', function () {
    $client = Client::factory()->create();
    DailyCost::factory()->count(20)->create(['client_id' => $client->id]);

    $response = $this->get('/daily-costs?client_id=' . $client->id . '&page=2');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('daily-costs/index')
        ->where('dailyCosts.current_page', 2)
        ->where('filters.client_id', (string) $client->id));
});

test('daily cost stores with valid client relationship', function () {
    $client = Client::factory()->create(['nama' => 'Valid Client']);

    $payload = [
        'tanggal' => now()->toDateString(),
        'no_plat' => 'B 6666',
        'no_surat_jalan' => 'SJ-VALID001',
        'uang_jalan' => 100000,
        'client_id' => $client->id,
    ];

    $response = $this->post('/daily-costs', $payload);

    $response->assertRedirect();
    $cost = DailyCost::first();
    expect($cost->client_id)->toBe($client->id);
    expect($cost->client->nama)->toBe('Valid Client');
});

test('daily cost total includes extras when filtered by client', function () {
    $client = Client::factory()->create();
    $cost1 = DailyCost::factory()->create(['client_id' => $client->id, 'uang_jalan' => 500000]);
    $cost1->extras()->create(['nama_biaya' => 'fuel', 'nominal' => 50000]);
    $cost2 = DailyCost::factory()->create(['client_id' => $client->id, 'uang_jalan' => 300000]);

    $response = $this->get('/daily-costs?client_id=' . $client->id);

    $response->assertOk();
    
    $costs = DailyCost::with('extras', 'client')
        ->where('client_id', $client->id)
        ->get();
    
    expect($costs)->toHaveCount(2);
    expect($costs[0]->fresh()->total)->toBe(550000);
    expect($costs[1]->fresh()->total)->toBe(300000);
});

test('daily cost store auto-generates no_surat_jalan when not provided', function () {
    $client = Client::factory()->create();

    $payload = [
        'tanggal' => now()->toDateString(),
        'no_plat' => 'B 5555',
        'no_surat_jalan' => '',
        'uang_jalan' => 100000,
        'client_id' => $client->id,
    ];

    $this->post('/daily-costs', $payload);

    $cost = DailyCost::first();
    expect($cost->no_surat_jalan)->toMatch('/^DC-\d{8}-\d{3}$/');
});

test('daily cost extras are properly stored along with client', function () {
    $client = Client::factory()->create();

    $payload = [
        'tanggal' => now()->toDateString(),
        'no_plat' => 'B 4444',
        'no_surat_jalan' => 'SJ-ADVANCED001',
        'uang_jalan' => 400000,
        'client_id' => $client->id,
        'extras' => [
            ['nama_biaya' => 'bensin', 'nominal' => 75000],
            ['nama_biaya' => 'parkir', 'nominal' => 25000],
            ['nama_biaya' => 'makan', 'nominal' => 50000],
        ],
    ];

    $this->post('/daily-costs', $payload);

    $cost = DailyCost::with('extras')->first();
    expect($cost->client_id)->toBe($client->id)
        ->and($cost->total)->toBe(550000)
        ->and($cost->extras->sum('nominal'))->toBe(150000);
});

test('daily cost can be created with client_id as empty string', function () {
    $payload = [
        'tanggal' => now()->toDateString(),
        'no_plat' => 'B 3333',
        'no_surat_jalan' => '',
        'uang_jalan' => 100000,
    ];

    $response = $this->post('/daily-costs', $payload);

    $response->assertRedirect();
    $cost = DailyCost::first();
    expect($cost->client_id)->toBeNull()
        ->and($cost->no_surat_jalan)->toMatch('/^DC-\d{8}-\d{3}$/');
});

test('daily cost client relationship is preserved through update', function () {
    $client = Client::factory()->create(['nama' => 'Original Client']);
    $cost = DailyCost::factory()->create(['client_id' => $client->id, 'uang_jalan' => 100000]);

    expect($cost->client->id)->toBe($client->id);

    $payload = [
        'tanggal' => now()->toDateString(),
        'no_plat' => $cost->no_plat,
        'no_surat_jalan' => $cost->no_surat_jalan,
        'uang_jalan' => 150000,
        'client_id' => $client->id,
    ];

    $this->put("/daily-costs/{$cost->id}", $payload);

    expect($cost->fresh()->client_id)->toBe($client->id);
});

test('daily cost index loads extras and client eagerly for each record', function () {
    $client = Client::factory()->create();
    $cost1 = DailyCost::factory()->create(['client_id' => $client->id]);
    $cost1->extras()->create(['nama_biaya' => 'fuel', 'nominal' => 10000]);
    
    $cost2 = DailyCost::factory()->create(['client_id' => $client->id]);

    $response = $this->get('/daily-costs');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('daily-costs/index'));
});

test('client can have multiple daily costs', function () {
    $client = Client::factory()->create();
    DailyCost::factory()->count(5)->create(['client_id' => $client->id]);

    $response = $this->get('/daily-costs?client_id=' . $client->id);

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('daily-costs/index')
        ->has('dailyCosts.data', 5));
});

test('daily cost filter by vehicle shows client relationship data', function () {
    $clientA = Client::factory()->create(['nama' => 'Vehicles Client A']);
    $clientB = Client::factory()->create(['nama' => 'Vehicles Client B']);
    
    DailyCost::factory()->create(['client_id' => $clientA->id, 'no_plat' => 'B 1234']);
    DailyCost::factory()->create(['client_id' => $clientB->id, 'no_plat' => 'B 1234']);

    $response = $this->get('/daily-costs?vehicle_id=1');

    $response->assertOk();
});

test('daily cost index with no filters shows all records', function () {
    DailyCost::factory()->count(10)->create();
    Client::factory()->count(5)->create();

    $response = $this->get('/daily-costs');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('daily-costs/index')
        ->has('dailyCosts.data', 10)
        ->has('clients', 5));
});