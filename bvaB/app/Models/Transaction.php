<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = [
        'reference',
        'type',
        'category',
        'amount',
        'recorded_by',
        'order_id',
        'agency_service_id',
        'date',
        'notes',
        'status',
    ];

    protected $hidden = [
        'order',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'date' => 'date',
        ];
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function agencyService(): BelongsTo
    {
        return $this->belongsTo(AgencyService::class);
    }
}
