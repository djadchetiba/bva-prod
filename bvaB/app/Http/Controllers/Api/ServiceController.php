<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServiceController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Service::query()->orderByDesc('is_favorite')->orderBy('name')->get()
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'max_discount' => ['sometimes', 'numeric', 'min:0'],
            'is_favorite' => ['sometimes', 'boolean'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
            'sub_services' => ['sometimes', 'array'],
            'sub_services.*.name' => ['required_with:sub_services', 'string', 'max:255'],
            'sub_services.*.price' => ['required_with:sub_services', 'numeric', 'min:0'],
        ]);

        // Price is auto-calculated from sub_services in the model's saving boot
        $service = Service::create($validated);
        return response()->json($service, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Service $service): JsonResponse
    {
        return response()->json($service);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id): JsonResponse
    {
        $service = Service::findOrFail($id);
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'max_discount' => ['sometimes', 'numeric', 'min:0'],
            'is_favorite' => ['sometimes', 'boolean'],
            'status' => ['sometimes', Rule::in(['active', 'inactive'])],
            'sub_services' => ['sometimes', 'array'],
            'sub_services.*.name' => ['required_with:sub_services', 'string', 'max:255'],
            'sub_services.*.price' => ['required_with:sub_services', 'numeric', 'min:0'],
        ]);

        // Price is auto-calculated from sub_services in the model's saving boot
        $service->update($validated);
        return response()->json($service->refresh());
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id): JsonResponse
    {
        $service = Service::findOrFail($id);
        if ($service->orders()->exists()) {
            return response()->json([
                'message' => 'Cannot delete this service because it has existing orders. Please remove or reassign those orders first.'
            ], 422);
        }

        $service->delete();
        return response()->json(['message' => 'Service deleted.']);
    }

    public function toggleFavorite($id): JsonResponse
    {
        $service = Service::findOrFail($id);
        $service->update(['is_favorite' => ! $service->is_favorite]);
        return response()->json($service->refresh());
    }
}
