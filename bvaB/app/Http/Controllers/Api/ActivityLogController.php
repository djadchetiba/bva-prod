<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ActivityLog::query()->with('user')->latest('created_at');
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
                $query->where('created_at', '>=', $dateFrom);
            }
        }

        return response()->json($query->paginate(50));
    }
}
