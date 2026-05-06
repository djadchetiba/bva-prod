<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Transaction::query()->with(['recorder', 'order', 'agencyService.agency', 'agencyService.subService'])->latest();
        foreach (['type', 'category'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }
        $period = $request->query('period', 'all_time');

        if ($period !== 'all_time') {
            $dateFrom = match ($period) {
                'daily' => now()->startOfDay(),
                'weekly' => now()->startOfWeek(\Carbon\Carbon::SUNDAY),
                'monthly' => now()->startOfMonth(),
                'yearly' => now()->startOfYear(),
                default => null,
            };
            if ($dateFrom) {
                $query->whereDate('date', '>=', $dateFrom);
            }
        } else {
            if ($request->filled('from_date')) {
                $query->whereDate('date', '>=', $request->input('from_date'));
            }
            if ($request->filled('to_date')) {
                $query->whereDate('date', '<=', $request->input('to_date'));
            }
        }
        return response()->json($query->paginate(10));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reference' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in(['cash_in', 'cash_out'])],
            'category' => ['required', Rule::in(['client_payment', 'supplier_payment', 'expense', 'other', 'agency_buy', 'agency_sell'])],
            'amount' => ['required', 'numeric', 'min:0'],
            'order_id' => ['nullable', 'exists:orders,id'],
            'agency_service_id' => ['nullable', 'exists:agency_services,id'],
            'date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);
        $validated['reference'] = $validated['reference'] ?? sprintf('INV-%s-%04d', now()->year, (Transaction::max('id') ?? 0) + 1);
        $validated['recorded_by'] = $request->user()->id;
        $transaction = Transaction::create($validated);
        return response()->json($transaction->load(['recorder', 'order', 'agencyService.agency', 'agencyService.subService']), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Transaction $transaction): JsonResponse
    {
        return response()->json($transaction->load(['recorder', 'order', 'agencyService.agency', 'agencyService.subService']));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Transaction $transaction): JsonResponse
    {
        $validated = $request->validate([
            'reference' => ['sometimes', 'string', 'max:255'],
            'type' => ['sometimes', Rule::in(['cash_in', 'cash_out'])],
            'category' => ['sometimes', Rule::in(['client_payment', 'supplier_payment', 'expense', 'other', 'agency_buy', 'agency_sell'])],
            'amount' => ['sometimes', 'numeric', 'min:0'],
            'order_id' => ['nullable', 'exists:orders,id'],
            'agency_service_id' => ['nullable', 'exists:agency_services,id'],
            'date' => ['sometimes', 'date'],
            'notes' => ['nullable', 'string'],
        ]);
        $transaction->update($validated);
        return response()->json($transaction->refresh()->load(['recorder', 'order', 'agencyService.agency', 'agencyService.subService']));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, Transaction $transaction): JsonResponse
    {
        if ($request->user()->role !== 'admin') {
            abort(403);
        }
        $transaction->delete();
        return response()->json(['message' => 'Transaction deleted.']);
    }

    /**
     * Confirm a pending transaction (admin/accountant only).
     */
    public function confirm(Transaction $transaction): JsonResponse
    {
        if ($transaction->status === 'confirmed') {
            return response()->json(['message' => 'Transaction is already confirmed.'], 422);
        }
        $transaction->update(['status' => 'confirmed']);
        return response()->json($transaction->refresh()->load(['recorder', 'order', 'agencyService.agency', 'agencyService.subService']));
    }

    /**
     * Reject/delete a pending transaction.
     */
    public function reject(Transaction $transaction): JsonResponse
    {
        if ($transaction->status === 'confirmed') {
            return response()->json(['message' => 'Cannot reject a confirmed transaction.'], 422);
        }
        $transaction->delete();
        return response()->json(['message' => 'Pending transaction rejected.']);
    }
}
