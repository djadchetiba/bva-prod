<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::query()->latest();
        if ($request->filled('role')) {
            $query->where('role', $request->string('role')->toString());
        }
        return response()->json($query->paginate(20));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in(['admin', 'agent', 'accountant'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'can_edit_after_lock' => ['nullable', 'boolean'],
        ]);
        $user = User::create($validated);
        return response()->json($user, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user): JsonResponse
    {
        return response()->json($user);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6'],
            'role' => ['sometimes', Rule::in(['admin', 'agent', 'accountant'])],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
            'can_edit_after_lock' => ['nullable', 'boolean'],
        ]);
        $validated = array_filter($validated, static fn ($value) => $value !== null);
        $user->update($validated);
        return response()->json($user->refresh());
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($request->user()->id === $user->id) {
            return response()->json(['message' => 'You cannot delete your own account.'], 422);
        }

        if (\App\Models\Order::where('agent_id', $user->id)->exists()) {
            return response()->json([
                'message' => 'Cannot delete this user because they have existing orders. Please reassign their orders first.'
            ], 422);
        }

        if (\App\Models\Transaction::where('recorded_by', $user->id)->exists()) {
            return response()->json([
                'message' => 'Cannot delete this user because they have recorded transactions.'
            ], 422);
        }

        $user->delete();
        return response()->json(['message' => 'User deleted.']);
    }
}
