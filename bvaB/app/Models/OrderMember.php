<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class OrderMember extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'order_id',
        'first_name',
        'last_name',
        'phone',
        'passport_number',
        'passport_expiry',
        'passport_wilaya',
        'is_main',
    ];

    protected function casts(): array
    {
        return [
            'passport_expiry' => 'date',
            'is_main' => 'boolean',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
