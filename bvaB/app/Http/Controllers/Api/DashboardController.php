<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $todayCashIn = (float) Transaction::query()
            ->where('type', 'cash_in')
            ->whereDate('date', today())
            ->sum('amount');

        $todayCashOut = (float) Transaction::query()
            ->where('type', 'cash_out')
            ->whereDate('date', today())
            ->sum('amount');

        $weeklyStats = Transaction::query()
            ->selectRaw('date, SUM(CASE WHEN type = "cash_in" THEN amount ELSE 0 END) as cash_in')
            ->selectRaw('SUM(CASE WHEN type = "cash_out" THEN amount ELSE 0 END) as cash_out')
            ->whereDate('date', '>=', now()->subDays(6)->toDateString())
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Scope orders for agent
        $ordersQuery = Order::query();
        if ($user->role === 'agent') {
            $ordersQuery->where('agent_id', $user->id);
        }

        $latestOrders = (clone $ordersQuery)
            ->with(['service', 'agent', 'order_members'])
            ->latest()
            ->limit(5)
            ->get();

        return response()->json([
            'today_cash_in'  => $todayCashIn,
            'today_cash_out' => $todayCashOut,
            'open_files'     => (clone $ordersQuery)->where('payment_status', '!=', 'canceled')->count(),
            'total_orders'   => $ordersQuery->count(),
            'weekly_stats'   => $weeklyStats,
            'latest_orders'  => $latestOrders,
        ]);
    }
}
