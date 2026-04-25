<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;

class OrderObserver
{
    public function created(Order $order): void
    {
        $this->log($order, 'Created order');
    }

    /**
     * Handle the Order "updated" event.
     */
    public function updated(Order $order): void
    {
        $this->log($order, 'Updated order');
    }

    /**
     * Handle the Order "deleted" event.
     */
    public function deleted(Order $order): void
    {
        $this->log($order, 'Deleted order');
    }

    /**
     * Handle the Order "restored" event.
     */
    public function restored(Order $order): void
    {
        //
    }

    /**
     * Handle the Order "force deleted" event.
     */
    public function forceDeleted(Order $order): void
    {
        //
    }

    protected function log(Order $order, string $action): void
    {
        if (! Auth::id()) {
            return;
        }
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'module' => $order->service?->name ?? 'Order',
            'created_at' => now(),
        ]);
    }
}
