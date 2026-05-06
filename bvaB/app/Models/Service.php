<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'name',
        'price',
        'max_discount',
        'is_favorite',
        'status',
        'sub_services',
    ];

    protected $hidden = [
        'orders',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'max_discount' => 'integer',
            'is_favorite' => 'boolean',
            'sub_services' => 'array',
        ];
    }

    public function setNameAttribute(string $value): void
    {
        $this->attributes['name'] = mb_strtoupper($value);
    }

    protected static function booted(): void
    {
        static::saving(function (Service $service) {
            $subServices = $service->sub_services ?? [];
            
            if (is_array($subServices)) {
                foreach ($subServices as &$subService) {
                    if (isset($subService['name'])) {
                        $subService['name'] = mb_strtoupper($subService['name']);
                    }
                }
            }
            $service->sub_services = $subServices;
            
            $service->price = array_sum(array_map(
                fn($item) => (int) round($item['price'] ?? 0),
                $subServices
            ));
        });
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
