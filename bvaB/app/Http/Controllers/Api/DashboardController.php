<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $period = $request->query('period', 'all_time');

        $transactionsQuery = Transaction::where('status', 'confirmed');
        $ordersQuery = Order::query();
        
        $prevTransactionsQuery = Transaction::where('status', 'confirmed');
        $prevOrdersQuery = Order::query();

        if ($period !== 'all_time') {
            $dateFrom = null;
            $prevDateFrom = null;
            $prevDateTo = null;

            switch ($period) {
                case 'daily':
                    $dateFrom = now()->startOfDay();
                    $prevDateFrom = now()->subDay()->startOfDay();
                    $prevDateTo = now()->subDay()->endOfDay();
                    break;
                case 'weekly':
                    $dateFrom = now()->startOfWeek(Carbon::SUNDAY);
                    $prevDateFrom = now()->subWeek()->startOfWeek(Carbon::SUNDAY);
                    $prevDateTo = now()->subWeek()->endOfWeek(Carbon::SATURDAY);
                    break;
                case 'monthly':
                    $dateFrom = now()->startOfMonth();
                    $prevDateFrom = now()->subMonth()->startOfMonth();
                    $prevDateTo = now()->subMonth()->endOfMonth();
                    break;
                case 'yearly':
                    $dateFrom = now()->startOfYear();
                    $prevDateFrom = now()->subYear()->startOfYear();
                    $prevDateTo = now()->subYear()->endOfYear();
                    break;
            }
            
            if ($dateFrom) {
                $transactionsQuery->where('date', '>=', $dateFrom->toDateString());
                $ordersQuery->where('created_at', '>=', $dateFrom);

                $prevTransactionsQuery->whereBetween('date', [$prevDateFrom->toDateString(), $prevDateTo->toDateString()]);
                $prevOrdersQuery->whereBetween('created_at', [$prevDateFrom, $prevDateTo]);
            }
        }

        // Scope orders for agent
        if ($user->role === 'agent') {
            $ordersQuery->where('agent_id', $user->id);
            $prevOrdersQuery->where('agent_id', $user->id);
        }

        $cashIn = (float) (clone $transactionsQuery)->where('type', 'cash_in')->sum('amount');
        $cashOut = (float) (clone $transactionsQuery)->where('type', 'cash_out')->sum('amount');
        $totalOrders = (clone $ordersQuery)->count();

        $prevCashIn = (float) (clone $prevTransactionsQuery)->where('type', 'cash_in')->sum('amount');
        $prevCashOut = (float) (clone $prevTransactionsQuery)->where('type', 'cash_out')->sum('amount');
        $prevTotalOrders = (clone $prevOrdersQuery)->count();

        $calculateGrowth = function ($current, $previous) {
            if ($previous == 0) return $current > 0 ? 100 : 0;
            return round((($current - $previous) / $previous) * 100, 1);
        };

        $trends = [
            'orders'      => $period === 'all_time' ? 0 : $calculateGrowth($totalOrders, $prevTotalOrders),
            'cash_in'     => $period === 'all_time' ? 0 : $calculateGrowth($cashIn, $prevCashIn),
            'cash_out'    => $period === 'all_time' ? 0 : $calculateGrowth($cashOut, $prevCashOut),
            'net_balance' => $period === 'all_time' ? 0 : $calculateGrowth($cashIn - $cashOut, $prevCashIn - $prevCashOut),
        ];

        $todayCashIn = (float) Transaction::where('status', 'confirmed')
            ->where('type', 'cash_in')
            ->whereDate('date', today())
            ->sum('amount');

        $weeklyStats = Transaction::where('status', 'confirmed')
            ->selectRaw('date, SUM(CASE WHEN type = "cash_in" THEN amount ELSE 0 END) as cash_in')
            ->selectRaw('SUM(CASE WHEN type = "cash_out" THEN amount ELSE 0 END) as cash_out')
            ->whereDate('date', '>=', now()->subDays(6)->toDateString())
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $latestOrders = (clone $ordersQuery)
            ->with(['service', 'agent', 'order_members'])
            ->latest()
            ->limit(5)
            ->get();

        return response()->json([
            'cash_in'        => $cashIn,
            'cash_out'       => $cashOut,
            'today_cash_in'  => $todayCashIn,
            'open_files'     => (clone $ordersQuery)->where('payment_status', '!=', 'canceled')->count(),
            'total_orders'   => $totalOrders,
            'weekly_stats'   => $weeklyStats,
            'latest_orders'  => $latestOrders,
            'trends'         => $trends,
        ]);
    }
}
