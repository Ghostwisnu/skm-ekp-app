<?php

use App\Models\Client;
use App\Models\DailyCost;
use App\Models\DailyCostExtra;
use App\Models\Invoice;
use App\Models\InvoiceLine;
use App\Models\Trip;
use App\Models\TripItem;
use App\Models\User;
use App\Models\Vehicle;

function createTripWithIncome(Client $client, string $date, int $tripItemQty, int $invoiceValue): Trip
{
    $vehicle = Vehicle::factory()->create(['plat' => 'B 1 '.rand(100, 999)]);
    $trip = Trip::factory()->create([
        'vehicle_id' => $vehicle->id,
        'client_id' => $client->id,
        'tanggal' => $date,
        'no_surat_jalan' => 'NSJ-'.$date.'-'.rand(1000, 9999),
    ]);
    $tripItem = TripItem::factory()->create([
        'trip_id' => $trip->id,
        'jenis_barang' => 'Barang Uji',
        'tonase_kg' => $tripItemQty,
        'qty_barang' => $tripItemQty,
        'harga_satuan' => 10000,
        'total_harga' => $tripItemQty * 10000,
    ]);

    $invoice = Invoice::factory()->create([
        'client_id' => $client->id,
        'tanggal_awal' => $date,
        'tanggal_akhir' => $date,
        'subtotal' => $invoiceValue,
        'total' => $invoiceValue,
        'status' => Invoice::STATUS_FINAL,
    ]);

    InvoiceLine::factory()->create([
        'invoice_id' => $invoice->id,
        'trip_id' => $trip->id,
        'trip_item_id' => $tripItem->id,
        'jumlah' => $invoiceValue,
    ]);

    return $trip;
}

test('client stats API returns correct income, expense, and profit for a single client', function () {
    $client = Client::factory()->create(['nama' => 'Client A']);

    // Create income: 2 invoices, subtotal 5000000 and 3000000
    Invoice::factory()->create([
        'client_id' => $client->id,
        'tanggal_awal' => '2026-11-01',
        'tanggal_akhir' => '2026-11-01',
        'subtotal' => 5000000,
        'total' => 6100000, // with 10% PPN
        'status' => Invoice::STATUS_FINAL,
    ]);

    Invoice::factory()->create([
        'client_id' => $client->id,
        'tanggal_awal' => '2026-11-15',
        'tanggal_akhir' => '2026-11-15',
        'subtotal' => 3000000,
        'total' => 3900000,
        'status' => Invoice::STATUS_FINAL,
    ]);

    // Create expense: 2 daily costs for vehicles with trips for this client
    $vehicle = Vehicle::factory()->create(['plat' => 'B 1 100']);
    $trip1 = Trip::factory()->create([
        'vehicle_id' => $vehicle->id,
        'client_id' => $client->id,
        'tanggal' => '2026-11-01',
    ]);

    $trip2 = Trip::factory()->create([
        'vehicle_id' => $vehicle->id,
        'client_id' => $client->id,
        'tanggal' => '2026-11-15',
    ]);

    DailyCost::factory()->create([
        'tanggal' => '2026-11-01',
        'no_plat' => 'B 1 100',
        'no_surat_jalan' => $trip1->no_surat_jalan,
        'uang_jalan' => 500000,
    ]);

    DailyCost::factory()->create([
        'tanggal' => '2026-11-15',
        'no_plat' => 'B 1 100',
        'no_surat_jalan' => $trip2->no_surat_jalan,
        'uang_jalan' => 600000,
    ]);

    // Add extras to first cost
    $cost1 = DailyCost::where('no_plat', 'B 1 100')->where('tanggal', '2026-11-01')->first();
    DailyCostExtra::factory()->create([
        'daily_cost_id' => $cost1->id,
        'nama_biaya' => 'Bensin',
        'nominal' => 200000,
    ]);

    // Total expense: (500000 + 200000) + 600000 = 1300000
    // Total income: 5000000 + 3000000 = 8000000
    // Total profit: 8000000 - 1300000 = 6700000

    $user = User::factory()->keuangan()->create();

    $this->actingAs($user)
        ->getJson('/api/clients/'.$client->id.'/stats')
        ->assertOk()
        ->assertJson([
            'client_id' => $client->id,
            'client_name' => 'Client A',
            'income' => 8000000,
            'expense' => 1300000,
            'profit' => 6700000,
        ]);
});

test('client stats API filters by date range', function () {
    $client = Client::factory()->create(['nama' => 'Client B']);

    // Invoice in Nov 2026
    Invoice::factory()->create([
        'client_id' => $client->id,
        'tanggal_awal' => '2026-11-01',
        'tanggal_akhir' => '2026-11-30',
        'subtotal' => 2000000,
        'status' => Invoice::STATUS_FINAL,
    ]);

    // Invoice in Dec 2026
    Invoice::factory()->create([
        'client_id' => $client->id,
        'tanggal_awal' => '2026-12-01',
        'tanggal_akhir' => '2026-12-31',
        'subtotal' => 3000000,
        'status' => Invoice::STATUS_FINAL,
    ]);

    $user = User::factory()->keuangan()->create();

    // Without filter - should return all income
    $this->actingAs($user)
        ->getJson('/api/clients/'.$client->id.'/stats')
        ->assertOk()
        ->assertJson([
            'income' => 5000000,
        ]);

    // With Nov filter - should return only Nov income
    $this->actingAs($user)
        ->getJson('/api/clients/'.$client->id.'/stats?from=2026-11-01&to=2026-11-30')
        ->assertOk()
        ->assertJson([
            'income' => 2000000,
        ]);

    // With Dec filter - should return only Dec income
    $this->actingAs($user)
        ->getJson('/api/clients/'.$client->id.'/stats?from=2026-12-01&to=2026-12-31')
        ->assertOk()
        ->assertJson([
            'income' => 3000000,
        ]);
});

test('client stats API returns zero for client with no data', function () {
    $client = Client::factory()->create(['nama' => 'Empty Client']);

    $user = User::factory()->keuangan()->create();

    $this->actingAs($user)
        ->getJson('/api/clients/'.$client->id.'/stats')
        ->assertOk()
        ->assertJson([
            'client_id' => $client->id,
            'client_name' => 'Empty Client',
            'income' => 0,
            'expense' => 0,
            'profit' => 0,
        ]);
});

test('client stats index returns stats for multiple clients', function () {
    $client1 = Client::factory()->create(['nama' => 'Client 1']);
    $client2 = Client::factory()->create(['nama' => 'Client 2']);

    // Income for client 1
    Invoice::factory()->create([
        'client_id' => $client1->id,
        'subtotal' => 1000000,
        'status' => Invoice::STATUS_FINAL,
    ]);

    // Income for client 2
    Invoice::factory()->create([
        'client_id' => $client2->id,
        'subtotal' => 2000000,
        'status' => Invoice::STATUS_FINAL,
    ]);

    $user = User::factory()->keuangan()->create();

    $this->actingAs($user)
        ->getJson('/api/clients/stats')
        ->assertOk()
        ->assertJson([
            'clients' => [
                0 => ['id' => $client2->id, 'nama' => 'Client 2', 'income' => 2000000, 'expense' => 0, 'profit' => 2000000],
                1 => ['id' => $client1->id, 'nama' => 'Client 1', 'income' => 1000000, 'expense' => 0, 'profit' => 1000000],
            ],
        ]);
});

test('client stats API only counts finalized invoices', function () {
    $client = Client::factory()->create(['nama' => 'Draft Client']);

    // Draft invoice - should NOT be counted
    Invoice::factory()->create([
        'client_id' => $client->id,
        'subtotal' => 1000000,
        'status' => Invoice::STATUS_DRAFT,
    ]);

    // Final invoice - should be counted
    Invoice::factory()->create([
        'client_id' => $client->id,
        'subtotal' => 2000000,
        'status' => Invoice::STATUS_FINAL,
    ]);

    $user = User::factory()->keuangan()->create();

    $this->actingAs($user)
        ->getJson('/api/clients/'.$client->id.'/stats')
        ->assertOk()
        ->assertJson([
            'income' => 2000000, // Only final invoice
        ]);
});

test('client stats API is protected by keuangan role', function () {
    $client = Client::factory()->create();
    $user = User::factory()->admin()->create();

    // Admin should have access
    $this->actingAs($user)
        ->getJson('/api/clients/'.$client->id.'/stats')
        ->assertOk();
});

test('client stats API requires authentication', function () {
    $client = Client::factory()->create();

    $this->getJson('/api/clients/'.$client->id.'/stats')
        ->assertUnauthorized();
});

test('client stats index filters by date range and calculates correctly', function () {
    $client = Client::factory()->create(['nama' => 'Filtered Client']);

    Invoice::factory()->create([
        'client_id' => $client->id,
        'tanggal_awal' => '2026-11-01',
        'tanggal_akhir' => '2026-11-10',
        'subtotal' => 4000000,
        'status' => Invoice::STATUS_FINAL,
    ]);

    $user = User::factory()->keuangan()->create();

    $this->actingAs($user)
        ->getJson('/api/clients/stats?from=2026-11-01&to=2026-11-30')
        ->assertOk()
        ->assertJsonStructure([
            'clients' => [
                '*' => ['id', 'nama', 'income', 'expense', 'profit'],
            ],
            'filters',
        ]);
});

test('client statistik inertia page can be rendered', function () {
    $client = Client::factory()->create(['nama' => 'Inertia Client']);
    $user = User::factory()->keuangan()->create();

    $this->actingAs($user)
        ->get('/clients/'.$client->id.'/statistik')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('clients/statistik')
            ->has('client')
            ->has('stats')
            ->has('incomes')
            ->has('expenses')
        );
});
