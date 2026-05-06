<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Service;
use App\Models\Transaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Order::query()->with(['service', 'agent', 'order_members'])->latest();

        if ($user->role === 'agent') {
            $query->where('agent_id', $user->id);
        }

        foreach (['service_id', 'payment_status', 'agent_id'] as $filter) {
            if ($request->filled($filter)) {
                $query->where($filter, $request->input($filter));
            }
        }
        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->input('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->input('to_date'));
        }

        return response()->json($query->paginate(10));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'service_id'    => ['required', 'exists:services,id'],
            'payment_status' => ['required', Rule::in(['paid', 'deposit', 'no_payment', 'canceled'])],
            'processing_status' => ['sometimes', Rule::in(['pending', 'completed', 'canceled'])],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'discount'      => ['nullable', 'numeric', 'min:0'],
            'notes'         => ['nullable', 'string'],
            'selected_sub_services' => ['sometimes', 'array'],
            'selected_sub_services.*' => ['array'],
            'selected_sub_services.*.name' => ['required', 'string'],
            'selected_sub_services.*.quantity' => ['required', 'integer', 'min:1'],
            'members'       => ['required', 'array', 'min:1'],
            'members.*.first_name'              => ['required', 'string', 'max:255'],
            'members.*.last_name'               => ['required', 'string', 'max:255'],
            'members.*.phone'                   => ['nullable', 'string', 'max:25'],
            'members.*.email'                   => ['nullable', 'email', 'max:255'],
            'members.*.passport_number'         => ['nullable', 'string', 'max:50'],
            'members.*.passport_extraction_date' => ['nullable', 'date'],
            'members.*.passport_expiry'         => ['nullable', 'date'],
            'members.*.passport_wilaya'         => ['nullable', 'string', 'max:255'],
            'members.*.is_main'                => ['nullable', 'boolean'],
        ]);

        // Main member must have a phone number
        $mainMember = collect($validated['members'])->first(fn($m) => !empty($m['is_main']));
        if ($mainMember && empty($mainMember['phone'])) {
            return response()->json(['message' => 'Main applicant phone number is required.'], 422);
        }
        if (!$mainMember && empty($validated['members'][0]['phone'])) {
            return response()->json(['message' => 'Main applicant phone number is required.'], 422);
        }

        // Cannot complete order unless fully paid
        if (($validated['processing_status'] ?? null) === 'completed' && $validated['payment_status'] !== 'paid') {
            return response()->json(['message' => 'Order cannot be marked as completed until it is fully paid.'], 422);
        }

        $service     = Service::findOrFail($validated['service_id']);
        $discount    = (int) round($validated['discount'] ?? 0);
        $this->ensureDiscountWithinLimit($discount, $service);

        $membersCount = count($validated['members']);
        $selectedSubServices = $this->resolveSelectedSubServices($service, $validated['selected_sub_services'] ?? []);
        $totalAmount = $this->calculateTotalAmount($service, $membersCount, $selectedSubServices, $discount);
        $reference   = sprintf('ORD-%s-%04d', now()->year, (Order::max('id') ?? 0) + 1);

        $order = Order::create([
            'reference'      => $reference,
            'agent_id'       => $request->user()->role === 'agent'
                ? $request->user()->id
                : ($request->input('agent_id', $request->user()->id)),
            'service_id'     => $service->id,
            'payment_status' => $validated['payment_status'],
            'deposit_amount' => $validated['payment_status'] === 'deposit' ? ($validated['deposit_amount'] ?? 0) : null,
            'total_amount'   => $totalAmount,
            'discount'       => $discount,
            'selected_sub_services' => $selectedSubServices,
            'notes'          => $validated['notes'] ?? null,
            'locked_at'      => now()->addMinutes(15),
        ]);

        foreach ($validated['members'] as $idx => $memberData) {
            $order->order_members()->create([
                ...$memberData,
                'is_main' => $memberData['is_main'] ?? ($idx === 0),
            ]);
        }

        $paymentAmount = 0;
        if ($validated['payment_status'] === 'paid') {
            $paymentAmount = $totalAmount;
        } elseif ($validated['payment_status'] === 'deposit') {
            $paymentAmount = $validated['deposit_amount'] ?? 0;
        }

        if ($paymentAmount > 0) {
            Transaction::create([
                'reference'   => sprintf('TXN-%s-%04d', now()->year, (Transaction::max('id') ?? 0) + 1),
                'type'        => 'cash_in',
                'category'    => 'client_payment',
                'amount'      => $paymentAmount,
                'recorded_by' => $request->user()->id,
                'order_id'    => $order->id,
                'date'        => today(),
                'notes'       => 'Initial payment for order ' . $order->reference,
                'status'      => 'pending',
            ]);
        }

        return response()->json($order->load(['service', 'agent', 'order_members']), 201);
    }

    public function show(Request $request, $id): JsonResponse
    {
        $order = Order::with(['service', 'agent', 'order_members'])->findOrFail($id);
        if ($request->user()->role === 'agent' && $order->agent_id !== $request->user()->id) {
            abort(403);
        }
        return response()->json($order);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $order = Order::findOrFail($id);
        $user = $request->user();

        if ($user->role === 'agent' && $order->agent_id !== $user->id) {
            abort(403);
        }

        // Agents can always change status fields, even after lock
        // Note: _token is a query-param fallback for the Bearer token — must be excluded
        $statusOnlyKeys = ['payment_status', 'processing_status', 'deposit_amount'];
        $inputKeys = array_diff(array_keys($request->all()), ['_token']);
        $nonStatusKeys = array_diff($inputKeys, $statusOnlyKeys);

        if ($user->role === 'agent' && !$user->can_edit_after_lock && now()->greaterThan($order->locked_at) && !empty($nonStatusKeys)) {
            return response()->json(['message' => 'Order is locked for editing.'], 403);
        }

        $validated = $request->validate([
            'service_id'     => ['sometimes', 'exists:services,id'],
            'payment_status' => ['sometimes', Rule::in(['paid', 'deposit', 'no_payment', 'canceled'])],
            'processing_status' => ['sometimes', Rule::in(['pending', 'completed', 'canceled'])],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'discount'       => ['nullable', 'numeric', 'min:0'],
            'notes'          => ['nullable', 'string'],
            'selected_sub_services' => ['sometimes', 'array'],
            'selected_sub_services.*' => ['array'],
            'selected_sub_services.*.name' => ['required', 'string'],
            'selected_sub_services.*.quantity' => ['required', 'integer', 'min:1'],
            'main_member_first_name' => ['sometimes', 'string', 'max:255'],
            'main_member_last_name'  => ['sometimes', 'string', 'max:255'],
        ]);

        // Cannot complete order unless fully paid
        $newProcessingStatus = $validated['processing_status'] ?? null;
        $newPaymentStatus = $validated['payment_status'] ?? $order->payment_status;
        if ($newProcessingStatus === 'completed' && $newPaymentStatus !== 'paid') {
            return response()->json(['message' => 'Order cannot be marked as completed until it is fully paid.'], 422);
        }

        // Bidirectional cancellation: either status canceled → force both canceled
        if ($newProcessingStatus === 'canceled') {
            $validated['payment_status'] = 'canceled';
        }
        if ($newPaymentStatus === 'canceled') {
            $validated['processing_status'] = 'canceled';
        }

        $service = isset($validated['service_id'])
            ? Service::findOrFail($validated['service_id'])
            : $order->service;

        $discount = (int) round(
            array_key_exists('discount', $validated) ? ($validated['discount'] ?? 0) : ($order->discount ?? 0)
        );
        $this->ensureDiscountWithinLimit($discount, $service);

        if (isset($validated['service_id']) || array_key_exists('selected_sub_services', $validated) || array_key_exists('discount', $validated)) {
            $selectedSubServices = $this->resolveSelectedSubServices(
                $service,
                $validated['selected_sub_services'] ?? ($order->selected_sub_services ?? [])
            );
            $validated['selected_sub_services'] = $selectedSubServices;
            $validated['discount'] = $discount;
            $validated['total_amount'] = $this->calculateTotalAmount(
                $service,
                max($order->order_members()->count(), 1),
                $selectedSubServices,
                $discount
            );
        } elseif (array_key_exists('discount', $validated)) {
            $validated['discount'] = $discount;
        }
        $oldStatus = $order->payment_status;
        $oldDeposit = $order->deposit_amount;
        
        $order->update($validated);

        if ($request->filled('main_member_first_name') || $request->filled('main_member_last_name')) {
            $mainMember = $order->order_members()->where('is_main', true)->first() ?? $order->order_members()->first();
            if ($mainMember) {
                if ($request->filled('main_member_first_name')) {
                    $mainMember->first_name = $validated['main_member_first_name'];
                }
                if ($request->filled('main_member_last_name')) {
                    $mainMember->last_name = $validated['main_member_last_name'];
                }
                $mainMember->save();
            }
        }
        // Compute additional payment if status changed
        $additionalPayment = 0;
        if ($order->payment_status === 'paid' && $oldStatus !== 'paid') {
            $previouslyPaid = $oldStatus === 'deposit' ? $oldDeposit : 0;
            $additionalPayment = $order->total_amount - $previouslyPaid;
        } elseif ($order->payment_status === 'deposit' && $oldStatus !== 'deposit') {
            $additionalPayment = $order->deposit_amount;
        } elseif ($order->payment_status === 'deposit' && $oldStatus === 'deposit') {
            $additionalPayment = $order->deposit_amount - $oldDeposit;
        }

        if ($additionalPayment > 0) {
            Transaction::create([
                'reference'   => sprintf('TXN-%s-%04d', now()->year, (Transaction::max('id') ?? 0) + 1),
                'type'        => 'cash_in',
                'category'    => 'client_payment',
                'amount'      => $additionalPayment,
                'recorded_by' => $user->id,
                'order_id'    => $order->id,
                'date'        => today(),
                'notes'       => 'Additional payment for order ' . $order->reference,
                'status'      => 'pending',
            ]);
        }

        return response()->json($order->refresh()->load(['service', 'agent', 'order_members']));
    }

    public function destroy($id): JsonResponse
    {
        $order = Order::findOrFail($id);
        $order->delete();
        return response()->json(['message' => 'Order deleted.']);
    }

    public function receipt(Request $request, $id)
    {
        $order = Order::with(['service', 'agent', 'order_members'])->findOrFail($id);
        if ($request->user()->role === 'agent' && $order->agent_id !== $request->user()->id) {
            abort(403);
        }
        $pdf = Pdf::loadView('pdf.order-receipt', ['order' => $order])
            ->setPaper('a4', 'portrait');
        return $pdf->download("commande-{$order->id}.pdf");
    }

    private function resolveSelectedSubServices(Service $service, array $selected): array
    {
        $keys = $this->selectedSubServiceKeys($selected);
        if (! $keys) {
            return [];
        }

        $quantities = [];
        foreach ($selected as $item) {
            $name = is_array($item) ? ($item['name'] ?? null) : $item;
            if (is_string($name) && $name !== '') {
                $quantities[$name] = is_array($item) ? (int) ($item['quantity'] ?? 1) : 1;
            }
        }

        $available = $service->sub_services ?? [];
        $availableNames = array_map(fn($item) => $item['name'] ?? '', $available);
        $invalid = array_values(array_diff($keys, $availableNames));

        if ($invalid) {
            throw ValidationException::withMessages([
                'selected_sub_services' => 'Unavailable sub service: ' . implode(', ', $invalid),
            ]);
        }

        $selectedLookup = array_flip($keys);
        $resolved = [];
        foreach ($available as $item) {
            $name = $item['name'] ?? '';
            if (isset($selectedLookup[$name])) {
                $resolved[] = [
                    'name' => $name,
                    'price' => (int) round($item['price'] ?? 0),
                    'quantity' => max(1, $quantities[$name] ?? 1),
                ];
            }
        }

        return $resolved;
    }

    private function selectedSubServiceKeys(array $selected): array
    {
        $names = [];
        foreach ($selected as $item) {
            $name = is_array($item) ? ($item['name'] ?? null) : $item;
            if (is_string($name) && $name !== '') {
                $names[] = $name;
            }
        }

        return array_values(array_unique($names));
    }

    private function calculateTotalAmount(Service $service, int $membersCount, array $selectedSubServices, int $discount = 0): int
    {
        if (empty($selectedSubServices)) {
            $subServicesAmount = (int) round($service->price) * $membersCount;
        } else {
            $subServicesAmount = array_sum(array_map(
                fn (array $item) => (int) round($item['price'] ?? 0) * (int) ($item['quantity'] ?? 1),
                $selectedSubServices
            ));
        }

        return max(0, $subServicesAmount - $discount);
    }

    private function ensureDiscountWithinLimit(int $discount, Service $service): void
    {
        $maxDiscount = (int) round($service->max_discount ?? 0);
        if ($discount > $maxDiscount) {
            throw ValidationException::withMessages([
                'discount' => "La remise ne peut pas dépasser le maximum autorisé ({$maxDiscount} DZD).",
            ]);
        }
        $grossAmount = (int) round($service->price);
        if ($discount > $grossAmount) {
            throw ValidationException::withMessages([
                'discount' => 'La remise ne peut pas dépasser le montant total du service.',
            ]);
        }
    }
}
