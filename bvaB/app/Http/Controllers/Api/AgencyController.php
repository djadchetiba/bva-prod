<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\AgencyService;
use App\Models\AgencySubService;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgencyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        // Agents can only see visible agencies
        if ($user->role === 'agent') {
            return response()->json(
                Agency::where('is_visible', true)->orderBy('company_name')->get()
            );
        }

        // Admins see all
        return response()->json(
            Agency::orderBy('company_name')->get()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'phone_1'     => ['nullable', 'string', 'max:25', 'regex:/^\d{10}$/'],
            'phone_2'     => ['nullable', 'string', 'max:25', 'regex:/^\d{10}$/'],
            'email'       => ['nullable', 'email', 'max:255'],
            'rc'          => ['nullable', 'string', 'max:50'],
            'nif'         => ['nullable', 'string', 'max:50'],
            'bp'          => ['nullable', 'string', 'max:50'],
            'nis'         => ['nullable', 'string', 'max:50'],
            'is_visible'  => ['sometimes', 'boolean'],
        ]);

        $agency = Agency::create($validated);
        return response()->json($agency, 201);
    }

    public function show(Request $request, $id): JsonResponse
    {
        $agency = Agency::with(['agencyServices.subService', 'agencySubServices'])->findOrFail($id);

        // Agents can only view visible agencies
        if ($request->user()->role === 'agent' && !$agency->is_visible) {
            abort(403, 'This agency is not visible to agents.');
        }

        return response()->json($agency);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $agency = Agency::findOrFail($id);
        $validated = $request->validate([
            'company_name' => ['sometimes', 'string', 'max:255'],
            'phone_1'     => ['nullable', 'string', 'max:25', 'regex:/^\d{10}$/'],
            'phone_2'     => ['nullable', 'string', 'max:25', 'regex:/^\d{10}$/'],
            'email'       => ['nullable', 'email', 'max:255'],
            'rc'          => ['nullable', 'string', 'max:50'],
            'nif'         => ['nullable', 'string', 'max:50'],
            'bp'          => ['nullable', 'string', 'max:50'],
            'nis'         => ['nullable', 'string', 'max:50'],
            'is_visible'  => ['sometimes', 'boolean'],
        ]);

        $agency->update($validated);
        return response()->json($agency->refresh());
    }

    public function destroy($id): JsonResponse
    {
        $agency = Agency::findOrFail($id);
        $agency->delete();
        return response()->json(['message' => 'Agency deleted.']);
    }

    public function toggleVisibility($id): JsonResponse
    {
        $agency = Agency::findOrFail($id);
        $agency->update(['is_visible' => !$agency->is_visible]);
        return response()->json($agency->refresh());
    }

    // ── Agency Sub-Service CRUD ──

    public function storeSubService(Request $request, $agencyId): JsonResponse
    {
        $agency = Agency::findOrFail($agencyId);

        if ($request->user()->role !== 'admin') {
            abort(403, 'Only admins can manage sub-services.');
        }

        $validated = $request->validate([
            'name'  => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
        ]);

        // Check unique name per agency
        $exists = AgencySubService::where('agency_id', $agencyId)
            ->where('name', $validated['name'])
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'A sub-service with this name already exists for this agency.',
            ], 422);
        }

        $subService = $agency->agencySubServices()->create($validated);
        return response()->json($subService, 201);
    }

    public function updateSubService(Request $request, $agencyId, $subServiceId): JsonResponse
    {
        $agency = Agency::findOrFail($agencyId);

        if ($request->user()->role !== 'admin') {
            abort(403, 'Only admins can manage sub-services.');
        }

        $subService = AgencySubService::where('agency_id', $agencyId)->findOrFail($subServiceId);
        $validated = $request->validate([
            'name'  => ['sometimes', 'string', 'max:255'],
            'price' => ['sometimes', 'numeric', 'min:0'],
        ]);

        // Check unique name if changed
        if (isset($validated['name'])) {
            $conflict = AgencySubService::where('agency_id', $agencyId)
                ->where('name', $validated['name'])
                ->where('id', '!=', $subServiceId)
                ->exists();

            if ($conflict) {
                return response()->json([
                    'message' => 'A sub-service with this name already exists for this agency.',
                ], 422);
            }
        }

        $subService->update($validated);

        // Update any completed transactions that reference this sub-service
        $this->syncTransactionsForSubService($subService, $agency, $request->user()->id);

        return response()->json($subService->refresh());
    }

    public function destroySubService($agencyId, $subServiceId): JsonResponse
    {
        $subService = AgencySubService::where('agency_id', $agencyId)->findOrFail($subServiceId);

        // Block deletion if deals reference this sub-service
        if ($subService->agencyServices()->exists()) {
            return response()->json([
                'message' => 'Cannot delete this sub-service because it has deals linked to it. Delete the deals first.',
            ], 422);
        }

        $subService->delete();

        return response()->json(['message' => 'Sub-service deleted.']);
    }

    // ── Agency Service CRUD ──

    public function showService(Request $request, $agencyId, $serviceId): JsonResponse
    {
        $agency = Agency::findOrFail($agencyId);

        if ($request->user()->role === 'agent' && !$agency->is_visible) {
            abort(403, 'This agency is not visible to agents.');
        }

        $service = AgencyService::where('agency_id', $agencyId)
            ->with(['subService', 'transaction.recorder'])
            ->findOrFail($serviceId);

        return response()->json($service);
    }

    public function storeService(Request $request, $agencyId): JsonResponse
    {
        $agency = Agency::findOrFail($agencyId);

        // Agents can only add services to visible agencies
        if ($request->user()->role === 'agent' && !$agency->is_visible) {
            abort(403, 'This agency is not visible to agents.');
        }

        $validated = $request->validate([
            'agency_sub_service_id' => ['required', 'exists:agency_sub_services,id,agency_id,' . $agencyId],
            'direction'             => ['required', 'in:buy,sell'],
            'quantity'              => ['sometimes', 'integer', 'min:1'],
            'status'                => ['sometimes', 'in:in_progress,completed'],
            'notes'                 => ['nullable', 'string', 'max:1000'],
        ]);

        $service = $agency->agencyServices()->create($validated);

        // Only create confirmed transaction when status is completed
        if ($service->status === 'completed') {
            $this->createAgencyTransaction($service, $agency, $request->user()->id, 'confirmed');
        }

        return response()->json($service->load('subService'), 201);
    }

    public function updateService(Request $request, $agencyId, $serviceId): JsonResponse
    {
        $agency = Agency::findOrFail($agencyId);

        // Agents can only edit services on visible agencies
        if ($request->user()->role === 'agent' && !$agency->is_visible) {
            abort(403, 'This agency is not visible to agents.');
        }

        $agencyService = AgencyService::where('agency_id', $agencyId)->findOrFail($serviceId);
        $validated = $request->validate([
            'agency_sub_service_id' => ['sometimes', 'exists:agency_sub_services,id,agency_id,' . $agencyId],
            'direction'             => ['sometimes', 'in:buy,sell'],
            'quantity'              => ['sometimes', 'integer', 'min:1'],
            'status'                => ['sometimes', 'in:in_progress,completed'],
            'notes'                 => ['nullable', 'string', 'max:1000'],
        ]);

        $oldStatus = $agencyService->status;
        $agencyService->update($validated);
        $newStatus = $agencyService->status;

        // Handle transaction based on status change
        if (isset($validated['status'])) {
            if ($oldStatus !== 'completed' && $newStatus === 'completed') {
                $this->createAgencyTransaction($agencyService, $agency, $request->user()->id, 'confirmed');
            } elseif ($oldStatus === 'completed' && $newStatus !== 'completed') {
                $this->deleteAgencyTransaction($agencyService);
            }
        }

        // Update transaction if sub-service or direction changed while completed
        if (($newStatus === 'completed') && (isset($validated['agency_sub_service_id']) || isset($validated['direction']))) {
            $this->updateAgencyTransaction($agencyService, $agency, $request->user()->id);
        }

        return response()->json($agencyService->refresh()->load('subService'));
    }

    public function destroyService($agencyId, $serviceId): JsonResponse
    {
        $agencyService = AgencyService::where('agency_id', $agencyId)->findOrFail($serviceId);
        $this->deleteAgencyTransaction($agencyService);
        $agencyService->delete();
        return response()->json(['message' => 'Agency service deleted.']);
    }

    public function overview(Request $request, $agencyId): JsonResponse
    {
        $agency = Agency::with('agencyServices.subService')->findOrFail($agencyId);

        // Agents can only view visible agencies
        if ($request->user()->role === 'agent' && !$agency->is_visible) {
            abort(403, 'This agency is not visible to agents.');
        }

        $completedServices = $agency->agencyServices->where('status', 'completed');

        $totalBought = $completedServices
            ->where('direction', 'buy')
            ->sum(fn ($s) => ($s->subService->price ?? 0) * ($s->quantity ?? 1));

        $totalSold = $completedServices
            ->where('direction', 'sell')
            ->sum(fn ($s) => ($s->subService->price ?? 0) * ($s->quantity ?? 1));

        $byService = $completedServices
            ->groupBy('agency_sub_service_id')
            ->map(function ($items) {
                $subService = $items->first()->subService;
                return [
                    'name' => $subService?->name ?? 'Unknown',
                    'buy_price' => $items->where('direction', 'buy')->sum(fn ($s) => ($s->subService->price ?? 0) * ($s->quantity ?? 1)),
                    'sell_price' => $items->where('direction', 'sell')->sum(fn ($s) => ($s->subService->price ?? 0) * ($s->quantity ?? 1)),
                ];
            })->values();

        return response()->json([
            'agency' => $agency,
            'total_bought' => $totalBought,
            'total_sold' => $totalSold,
            'balance' => $totalSold - $totalBought,
            'by_service' => $byService,
        ]);
    }

    // ── Cashflow Transaction Helpers ──

    private function createAgencyTransaction(AgencyService $service, Agency $agency, int $userId, string $status = 'confirmed'): void
    {
        $this->deleteAgencyTransaction($service);

        $direction = $service->direction;
        $subService = $service->subService;
        $subServiceName = $subService?->name ?? 'Unknown';
        $quantity = $service->quantity ?? 1;
        $amount = ($subService?->price ?? 0) * $quantity;

        Transaction::create([
            'reference'         => sprintf('AG-%s-%04d', now()->year, (Transaction::max('id') ?? 0) + 1),
            'type'              => $direction === 'buy' ? 'cash_out' : 'cash_in',
            'category'          => $direction === 'buy' ? 'agency_buy' : 'agency_sell',
            'amount'            => $amount,
            'recorded_by'       => $userId,
            'agency_service_id' => $service->id,
            'date'              => now()->toDateString(),
            'notes'             => $agency->company_name . ' — ' . $subServiceName . ' (' . $direction . ')',
            'status'            => $status,
        ]);
    }

    private function updateAgencyTransaction(AgencyService $service, Agency $agency, int $userId): void
    {
        $existing = Transaction::where('agency_service_id', $service->id)->first();

        $direction = $service->direction;
        $subService = $service->subService;
        $subServiceName = $subService?->name ?? 'Unknown';
        $quantity = $service->quantity ?? 1;
        $amount = ($subService?->price ?? 0) * $quantity;

        if ($existing) {
            $existing->update([
                'type'     => $direction === 'buy' ? 'cash_out' : 'cash_in',
                'category' => $direction === 'buy' ? 'agency_buy' : 'agency_sell',
                'amount'   => $amount,
                'notes'    => $agency->company_name . ' — ' . $subServiceName . ' (' . $direction . ')',
            ]);
        } else {
            $this->createAgencyTransaction($service, $agency, $userId, 'confirmed');
        }
    }

    private function deleteAgencyTransaction(AgencyService $service): void
    {
        Transaction::where('agency_service_id', $service->id)->delete();
    }

    private function syncTransactionsForSubService(AgencySubService $subService, Agency $agency, int $userId): void
    {
        foreach ($subService->agencyServices as $service) {
            if ($service->status === 'completed') {
                $this->updateAgencyTransaction($service, $agency, $userId);
            }
        }
    }
}
