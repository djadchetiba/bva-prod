<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'reference',
        'agent_id',
        'service_id',
        'payment_status',
        'processing_status',
        'deposit_amount',
        'total_amount',
        'discount',
        'selected_sub_services',
        'notes',
        'locked_at',
    ];

    protected $hidden = [
        'members',
        'transactions',
    ];

    protected function casts(): array
    {
        return [
            'deposit_amount' => 'integer',
            'total_amount' => 'integer',
            'discount' => 'integer',
            'selected_sub_services' => 'array',
            'locked_at' => 'datetime',
            'processing_status' => 'string',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(OrderMember::class);
    }

    public function order_members(): HasMany
    {
        return $this->hasMany(OrderMember::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
