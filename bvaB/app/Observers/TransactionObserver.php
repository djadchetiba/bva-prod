<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\Transaction;
use Illuminate\Support\Facades\Auth;

class TransactionObserver
{
    public function created(Transaction $transaction): void
    {
        $this->log($transaction, 'Created transaction');
    }

    /**
     * Handle the Transaction "updated" event.
     */
    public function updated(Transaction $transaction): void
    {
        $this->log($transaction, 'Updated transaction');
    }

    /**
     * Handle the Transaction "deleted" event.
     */
    public function deleted(Transaction $transaction): void
    {
        $this->log($transaction, 'Deleted transaction');
    }

    /**
     * Handle the Transaction "restored" event.
     */
    public function restored(Transaction $transaction): void
    {
        //
    }

    /**
     * Handle the Transaction "force deleted" event.
     */
    public function forceDeleted(Transaction $transaction): void
    {
        //
    }

    protected function log(Transaction $transaction, string $action): void
    {
        if (! Auth::id()) {
            return;
        }
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'module' => $transaction->order?->service?->name ?? 'Cash Flow',
            'created_at' => now(),
        ]);
    }
}
