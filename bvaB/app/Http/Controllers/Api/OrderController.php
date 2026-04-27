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

        return response()->json($query->paginate(20));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'service_id'    => ['required', 'exists:services,id'],
            'payment_status' => ['required', Rule::in(['paid', 'deposit', 'no_payment', 'canceled'])],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'notes'         => ['nullable', 'string'],
            'members'       => ['required', 'array', 'min:1'],
            'members.*.first_name'       => ['required', 'string', 'max:255'],
            'members.*.last_name'        => ['required', 'string', 'max:255'],
            'members.*.phone'            => ['nullable', 'string', 'max:25'],
            'members.*.passport_number'  => ['nullable', 'string', 'max:50'],
            'members.*.passport_expiry'  => ['nullable', 'date'],
            'members.*.passport_wilaya'  => ['nullable', 'string', 'max:255'],
            'members.*.is_main'          => ['nullable', 'boolean'],
        ]);

        $service     = Service::findOrFail($validated['service_id']);
        $membersCount = count($validated['members']);
        $reference   = sprintf('ORD-%s-%04d', now()->year, (Order::max('id') ?? 0) + 1);

        $order = Order::create([
            'reference'      => $reference,
            'agent_id'       => $request->user()->role === 'agent'
                ? $request->user()->id
                : ($request->input('agent_id', $request->user()->id)),
            'service_id'     => $service->id,
            'payment_status' => $validated['payment_status'],
            'deposit_amount' => $validated['payment_status'] === 'deposit' ? ($validated['deposit_amount'] ?? 0) : null,
            'total_amount'   => $service->price * $membersCount,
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
            $paymentAmount = $service->price * $membersCount;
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

    public function show(Request $request, Order $order): JsonResponse
    {
        if ($request->user()->role === 'agent' && $order->agent_id !== $request->user()->id) {
            abort(403);
        }
        return response()->json($order->load(['service', 'agent', 'order_members']));
    }

    public function update(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();

        if ($user->role === 'agent' && $order->agent_id !== $user->id) {
            abort(403);
        }
        if ($user->role === 'agent' && !$user->can_edit_after_lock && now()->greaterThan($order->locked_at)) {
            return response()->json(['message' => 'Order is locked for editing.'], 403);
        }

        $validated = $request->validate([
            'service_id'     => ['sometimes', 'exists:services,id'],
            'payment_status' => ['sometimes', Rule::in(['paid', 'deposit', 'no_payment', 'canceled'])],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'notes'          => ['nullable', 'string'],
        ]);

        if (isset($validated['service_id'])) {
            $service = Service::findOrFail($validated['service_id']);
            $validated['total_amount'] = $service->price * max($order->order_members()->count(), 1);
        }
        $oldStatus = $order->payment_status;
        $oldDeposit = $order->deposit_amount;
        
        $order->update($validated);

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

    public function destroy(Order $order): JsonResponse
    {
        $order->delete();
        return response()->json(['message' => 'Order deleted.']);
    }

    public function receipt(Order $order)
    {
        $order->load(['service', 'agent', 'order_members']);
        $pdf = Pdf::loadView('pdf.order-receipt', ['order' => $order]);
        return $pdf->download("commande-{$order->id}.pdf");
    }
}
