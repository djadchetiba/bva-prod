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

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->input('date'));
        } else {
            $query->whereDate('created_at', today());
        }

        return response()->json($query->paginate(50));
    }
}
