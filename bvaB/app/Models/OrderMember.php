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
        'email',
        'passport_number',
        'passport_extraction_date',
        'passport_expiry',
        'passport_wilaya',
        'is_main',
    ];

    protected $hidden = [
        'order',
    ];

    protected function casts(): array
    {
        return [
            'passport_extraction_date' => 'date',
            'passport_expiry' => 'date',
            'is_main' => 'boolean',
        ];
    }

    public function setFirstNameAttribute(string $value): void
    {
        $this->attributes['first_name'] = mb_strtoupper($value);
    }

    public function setLastNameAttribute(string $value): void
    {
        $this->attributes['last_name'] = mb_strtoupper($value);
    }

    public function setPassportWilayaAttribute(?string $value): void
    {
        $this->attributes['passport_wilaya'] = $value !== null ? mb_strtoupper($value) : null;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
