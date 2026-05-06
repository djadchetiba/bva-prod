<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderMemberController extends Controller
{
    public function store(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:255'],
            'passport_number' => ['nullable', 'string', 'max:50'],
            'passport_extraction_date' => ['nullable', 'date'],
            'passport_expiry' => ['nullable', 'date'],
            'passport_wilaya' => ['nullable', 'string', 'max:255'],
            'is_main' => ['sometimes', 'boolean'],
        ]);
        $member = $order->members()->create($validated);
        return response()->json($member, 201);
    }

    public function update(Request $request, Order $order, OrderMember $member): JsonResponse
    {
        abort_if($member->order_id !== $order->id, 404);
        $validated = $request->validate([
            'first_name' => ['sometimes', 'string', 'max:255'],
            'last_name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:255'],
            'passport_number' => ['nullable', 'string', 'max:50'],
            'passport_extraction_date' => ['nullable', 'date'],
            'passport_expiry' => ['nullable', 'date'],
            'passport_wilaya' => ['nullable', 'string', 'max:255'],
            'is_main' => ['sometimes', 'boolean'],
        ]);
        $member->update($validated);
        return response()->json($member->refresh());
    }

    public function destroy(Order $order, OrderMember $member): JsonResponse
    {
        abort_if($member->order_id !== $order->id, 404);
        $member->delete();
        return response()->json(['message' => 'Member removed.']);
    }
}
