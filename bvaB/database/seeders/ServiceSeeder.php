<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $services = [
            ['name' => 'VISA FRANCE', 'price' => 12000, 'is_favorite' => true, 'status' => 'active'],
            ['name' => 'VISA ITALY', 'price' => 11000, 'is_favorite' => true, 'status' => 'active'],
            ['name' => 'VISA SPAIN', 'price' => 10500, 'is_favorite' => false, 'status' => 'active'],
            ['name' => 'VISA TURKEY', 'price' => 9000, 'is_favorite' => false, 'status' => 'active'],
            ['name' => 'VISA UK', 'price' => 18000, 'is_favorite' => false, 'status' => 'inactive'],
        ];
        foreach ($services as $service) {
            Service::query()->updateOrCreate(['name' => $service['name']], $service);
        }
    }
}
