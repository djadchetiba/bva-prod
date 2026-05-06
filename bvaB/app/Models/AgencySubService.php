<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AgencySubService extends Model
{
    protected $fillable = [
        'agency_id',
        'name',
        'price',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
        ];
    }

    public function setNameAttribute(string $value): void
    {
        $this->attributes['name'] = mb_strtoupper($value);
    }

    public function agency(): BelongsTo
    {
        return $this->belongsTo(Agency::class);
    }

    public function agencyServices(): HasMany
    {
        return $this->hasMany(AgencyService::class);
    }
}
