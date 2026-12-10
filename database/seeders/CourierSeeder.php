<?php

namespace Database\Seeders;

use App\Enums\CourierLevel;
use App\Enums\VehicleType;
use App\Models\Courier;
use Illuminate\Database\Seeder;

class CourierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();

        $featuredCouriers = [
            [
                'code' => 'KUR-00001',
                'name' => 'Budiono Hadi Agung',
                'email' => 'budiono.agung@aplikasikurir.test',
                'phone' => '081234567801',
                'level' => CourierLevel::JUNIOR,
                'vehicle_type' => VehicleType::MOTORCYCLE,
                'vehicle_plate' => 'B 4123 XYZ',
                'address' => 'Jl. Sudirman No. 10',
                'city' => 'Jakarta Selatan',
                'is_active' => true,
                'created_at' => $now->copy()->subDays(10),
                'updated_at' => $now->copy()->subDays(10),
            ],
            [
                'code' => 'KUR-00002',
                'name' => 'Budi Santoso',
                'email' => 'budi.santoso@aplikasikurir.test',
                'phone' => '081234567802',
                'level' => CourierLevel::REGULAR,
                'vehicle_type' => VehicleType::CAR,
                'vehicle_plate' => 'B 1928 ABC',
                'address' => 'Jl. Asia Afrika No. 45',
                'city' => 'Bandung',
                'is_active' => true,
                'created_at' => $now->copy()->subDays(8),
                'updated_at' => $now->copy()->subDays(8),
            ],
            [
                'code' => 'KUR-00003',
                'name' => 'Agung Pratama',
                'email' => 'agung.pratama@aplikasikurir.test',
                'phone' => '081234567803',
                'level' => CourierLevel::BEGINNER,
                'vehicle_type' => VehicleType::BICYCLE,
                'vehicle_plate' => null,
                'address' => 'Jl. Malioboro No. 88',
                'city' => 'Yogyakarta',
                'is_active' => true,
                'created_at' => $now->copy()->subDays(6),
                'updated_at' => $now->copy()->subDays(6),
            ],
            [
                'code' => 'KUR-00004',
                'name' => 'Siti Rahmawati',
                'email' => 'siti.rahmawati@aplikasikurir.test',
                'phone' => '081234567804',
                'level' => CourierLevel::SENIOR,
                'vehicle_type' => VehicleType::VAN,
                'vehicle_plate' => 'L 7731 DEF',
                'address' => 'Jl. Tunjungan No. 12',
                'city' => 'Surabaya',
                'is_active' => true,
                'created_at' => $now->copy()->subDays(4),
                'updated_at' => $now->copy()->subDays(4),
            ],
            [
                'code' => 'KUR-00005',
                'name' => 'Rizky Mahendra',
                'email' => 'rizky.mahendra@aplikasikurir.test',
                'phone' => '081234567805',
                'level' => CourierLevel::MASTER,
                'vehicle_type' => VehicleType::TRUCK,
                'vehicle_plate' => 'H 9012 GHI',
                'address' => 'Jl. Pandanaran No. 33',
                'city' => 'Semarang',
                'is_active' => true,
                'created_at' => $now->copy()->subDays(2),
                'updated_at' => $now->copy()->subDays(2),
            ],
        ];

        foreach ($featuredCouriers as $courierData) {
            Courier::updateOrCreate(
                ['code' => $courierData['code']],
                $courierData
            );
        }

        if (Courier::count() < 25) {
            Courier::factory()->count(25 - Courier::count())->create();
        }
    }
}
