<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function servicesBreakdown(Request $request): JsonResponse
    {
        $period = $request->query('period', 'all_time');
        $query = Order::query()
            ->select('services.id as service_id', 'services.name as service_name', DB::raw('count(orders.id) as count'))
            ->join('services', 'services.id', '=', 'orders.service_id')
            ->groupBy('services.id', 'services.name');

        if ($period !== 'all_time') {
            $dateFrom = match ($period) {
                'daily' => now()->startOfDay(),
                'weekly' => now()->startOfWeek(\Carbon\Carbon::SUNDAY),
                'monthly' => now()->startOfMonth(),
                'yearly' => now()->startOfYear(),
                default => null,
            };
            if ($dateFrom) {
                $query->where('orders.created_at', '>=', $dateFrom);
            }
        }

        $rows = $query->get();

        $total = max($rows->sum('count'), 1);
        $result = $rows->map(fn ($row) => [
            'service_id' => (int) $row->service_id,
            'service_name' => $row->service_name,
            'name' => $row->service_name,
            'count' => (int) $row->count,
            'percentage' => round(((int) $row->count / $total) * 100, 1),
        ]);

        return response()->json($result);
    }

    public function summary(): JsonResponse
    {
        $cashIn = (float) Transaction::query()->where('type', 'cash_in')->sum('amount');
        $cashOut = (float) Transaction::query()->where('type', 'cash_out')->sum('amount');

        return response()->json([
            'total_orders' => Order::query()->count(),
            'cash_in' => $cashIn,
            'cash_out' => $cashOut,
            'net_balance' => $cashIn - $cashOut,
        ]);
    }
}
