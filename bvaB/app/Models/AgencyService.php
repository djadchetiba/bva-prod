<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AgencyService extends Model
{
    protected $fillable = [
        'agency_id',
        'agency_sub_service_id',
        'direction',
        'quantity',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'string',
        ];
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function subService(): BelongsTo
    {
        return $this->belongsTo(AgencySubService::class, 'agency_sub_service_id');
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class, 'agency_service_id');
    }
}
