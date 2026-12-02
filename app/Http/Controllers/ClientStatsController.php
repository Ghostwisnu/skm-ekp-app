<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\DailyCost;
use App\Models\Invoice;
use App\Models\Trip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class ClientStatsController extends Controller
{
    /**
     * Get client statistics including income, expense, and profit.
     *
     * @return JsonResponse
     */
    public function __invoke(Request $request, Client $client)
    {
        $filters = $request->only(['from', 'to']);

        $stats = $this->calculateStats($client->id, $filters);

        return response()->json([
            'client_id' => $client->id,
            'client_name' => $client->nama,
            'income' => $stats['income'],
            'expense' => $stats['expense'],
            'profit' => $stats['profit'],
            'period' => [
                'from' => $filters['from'] ?? null,
                'to' => $filters['to'] ?? null,
            ],
        ]);
    }

    /**
     * Calculate income, expense, and profit for a client.
     *
     * @return array{income: int, expense: int, profit: int}
     */
    private function calculateStats(int $clientId, array $filters): array
    {
        // Get income from invoices (subtotal, before PPN and PPH)
        $income = (int) Invoice::query()
            ->when($filters['from'] ?? null, fn ($q) => $q->whereDate('tanggal_awal', '>=', $filters['from']))
            ->when($filters['to'] ?? null, fn ($q) => $q->whereDate('tanggal_akhir', '<=', $filters['to']))
            ->where('client_id', $clientId)
            ->where('status', Invoice::STATUS_FINAL)
            ->sum('subtotal');

        // Get expense from daily costs for vehicles that have trips for this client
        // Expenses are costs associated with trips done for this client
        // DailyCost has trip relationship via no_surat_jalan
        $expense = (int) DailyCost::query()
            ->with('extras', 'trip')
            ->when($filters['from'] ?? null, fn ($q) => $q->whereDate('tanggal', '>=', $filters['from']))
            ->when($filters['to'] ?? null, fn ($q) => $q->whereDate('tanggal', '<=', $filters['to']))
            ->whereHas('trip', fn ($q) => $q->where('client_id', $clientId))
            ->get()
            ->sum(fn (DailyCost $cost): int => $cost->uang_jalan + $cost->extras->sum('nominal'));

        return [
            'income' => $income,
            'expense' => $expense,
            'profit' => $income - $expense,
        ];
    }

    /**
     * Get statistics for all clients with optional filters.
     *
     * @return JsonResponse
     */
    public function index(Request $request)
    {
        $filters = $request->only(['from', 'to']);

        // Get client IDs that have data (invoices or trips with expenses) within the filters
        $clientIds = Client::query()
            ->when($filters['from'] ?? null, fn ($q) => $q->where(function ($query) use ($filters) {
                $query->whereHas('trips', fn ($q) => $q->whereDate('tanggal', '>=', $filters['from']))
                    ->orWhereHas('invoices', fn ($q) => $q->whereDate('tanggal_awal', '>=', $filters['from']))
                    ->orWhereHas('dailyCosts.trip', fn ($q) => $q->whereDate('tanggal', '>=', $filters['from']));
            }))
            ->when($filters['to'] ?? null, fn ($q) => $q->where(function ($query) use ($filters) {
                $query->whereHas('trips', fn ($q) => $q->whereDate('tanggal', '<=', $filters['to']))
                    ->orWhereHas('invoices', fn ($q) => $q->whereDate('tanggal_akhir', '<=', $filters['to']))
                    ->orWhereHas('dailyCosts.trip', fn ($q) => $q->whereDate('tanggal', '<=', $filters['to']));
            }))
            ->pluck('id');

        $clients = Client::query()
            ->whereIn('id', $clientIds)
            ->get();

        $stats = $this->calculateStatsForClients($clients, $filters);

        // Filter out clients with zero income and expense, then sort by income descending
        $stats = $stats
            ->filter(fn ($s) => $s['income'] > 0 || $s['expense'] > 0)
            ->values()
            ->sortByDesc('income')
            ->values();

        return response()->json([
            'clients' => $stats,
            'filters' => $filters,
        ]);
    }

    /**
     * Display statistics for a specific client (Inertia page).
     */
    public function show(Request $request, Client $client): Response
    {
        $filters = $request->only(['from', 'to']);

        $invoices = Invoice::query()
            ->when($filters['from'] ?? null, fn ($q) => $q->whereDate('tanggal_awal', '>=', $filters['from']))
            ->when($filters['to'] ?? null, fn ($q) => $q->whereDate('tanggal_akhir', '<=', $filters['to']))
            ->where('client_id', $client->id)
            ->where('status', Invoice::STATUS_FINAL)
            ->get()
            ->map(fn ($invoice) => [
                'id' => $invoice->id,
                'no_invoice' => $invoice->no_invoice,
                'tanggal_awal' => $invoice->tanggal_awal->format('Y-m-d'),
                'tanggal_akhir' => $invoice->tanggal_akhir->format('Y-m-d'),
                'subtotal' => $invoice->subtotal,
                'ppn_nominal' => $invoice->ppn_nominal,
                'total' => $invoice->total,
                'status' => $invoice->status,
            ]);

        // Get expenses from daily costs for vehicles that have trips for this client
        $expenseCosts = DailyCost::query()
            ->with('extras', 'trip')
            ->when($filters['from'] ?? null, fn ($q) => $q->whereDate('tanggal', '>=', $filters['from']))
            ->when($filters['to'] ?? null, fn ($q) => $q->whereDate('tanggal', '<=', $filters['to']))
            ->whereHas('trip', fn ($q) => $q->where('client_id', $client->id))
            ->get();

        $expenses = $expenseCosts->map(fn ($cost) => [
            'id' => $cost->id,
            'tanggal' => $cost->tanggal->format('Y-m-d'),
            'no_plat' => $cost->no_plat,
            'uang_jalan' => $cost->uang_jalan,
            'total' => $cost->total,
            'extras' => $cost->extras->map(fn ($extra) => [
                'id' => $extra->id,
                'nama_biaya' => $extra->nama_biaya,
                'nominal' => $extra->nominal,
            ]),
        ]);

        // Calculate totals
        $totalIncome = $invoices->sum('subtotal');
        $totalExpense = $expenseCosts->sum(fn ($cost) => $cost->uang_jalan + $cost->extras->sum('nominal'));
        $profit = $totalIncome - $totalExpense;

        return Inertia::render('clients/statistik', [
            'client' => $client,
            'filters' => (object) $filters,
            'clients' => Client::query()->orderBy('nama')->get(['id', 'nama']),
            'stats' => [
                'income' => $totalIncome,
                'expense' => $totalExpense,
                'profit' => $profit,
            ],
            'incomes' => $invoices,
            'expenses' => $expenses,
        ]);
    }

    /**
     * Display statistics for all clients (Inertia page).
     */
    public function indexPage(Request $request): Response
    {
        $filters = $request->only(['from', 'to']);

        // Get client IDs that have data (invoices or trips with expenses) within the filters
        $clientIds = Client::query()
            ->when($filters['from'] ?? null, fn ($q) => $q->where(function ($query) use ($filters) {
                $query->whereHas('trips', fn ($q) => $q->whereDate('tanggal', '>=', $filters['from']))
                    ->orWhereHas('invoices', fn ($q) => $q->whereDate('tanggal_awal', '>=', $filters['from']))
                    ->orWhereHas('dailyCosts.trip', fn ($q) => $q->whereDate('tanggal', '>=', $filters['from']));
            }))
            ->when($filters['to'] ?? null, fn ($q) => $q->where(function ($query) use ($filters) {
                $query->whereHas('trips', fn ($q) => $q->whereDate('tanggal', '<=', $filters['to']))
                    ->orWhereHas('invoices', fn ($q) => $q->whereDate('tanggal_akhir', '<=', $filters['to']))
                    ->orWhereHas('dailyCosts.trip', fn ($q) => $q->whereDate('tanggal', '<=', $filters['to']));
            }))
            ->pluck('id');

        $clients = Client::query()
            ->whereIn('id', $clientIds)
            ->get()
            ->map(fn ($client) => [
                'id' => $client->id,
                'label' => $client->nama,
                'value' => $client->id,
            ]);

        // Calculate stats for all clients
        $stats = collect();
        foreach ($clientIds as $clientId) {
            $clientStats = $this->calculateStats($clientId, $filters);
            if ($clientStats['income'] > 0 || $clientStats['expense'] > 0) {
                $client = Client::find($clientId);
                $stats->push([
                    'id' => $clientId,
                    'nama' => $client?->nama ?? 'Unknown',
                    'income' => $clientStats['income'],
                    'expense' => $clientStats['expense'],
                    'profit' => $clientStats['profit'],
                ]);
            }
        }

        $stats = $stats->sortByDesc('income')->values();

        return Inertia::render('clients/statistik-list', [
            'filters' => (object) $filters,
            'clients' => $clients,
            'stats' => $stats,
        ]);
    }

    /**
     * Calculate statistics for multiple clients.
     */
    private function calculateStatsForClients(Collection $clients, array $filters): Collection
    {
        return $clients->map(function (Client $client) use ($filters) {
            $stats = $this->calculateStats($client->id, $filters);

            return [
                'id' => $client->id,
                'nama' => $client->nama,
                'income' => $stats['income'],
                'expense' => $stats['expense'],
                'profit' => $stats['profit'],
            ];
        });
    }
}
