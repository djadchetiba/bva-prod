<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agency extends Model
{
    protected $fillable = [
        'company_name',
        'phone_1',
        'phone_2',
        'email',
        'rc',
        'nif',
        'bp',
        'nis',
        'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
        ];
    }

    public function setCompanyNameAttribute(string $value): void
    {
        $this->attributes['company_name'] = mb_strtoupper($value);
    }

    public function agencyServices(): HasMany
    {
        return $this->hasMany(AgencyService::class);
    }

    public function agencySubServices(): HasMany
    {
        return $this->hasMany(AgencySubService::class);
    }
}
