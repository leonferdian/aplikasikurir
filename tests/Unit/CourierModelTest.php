<?php

namespace Tests\Unit;

use App\Enums\CourierLevel;
use App\Enums\VehicleType;
use App\Models\Courier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourierModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_courier_auto_generates_unique_uppercase_code_when_omitted(): void
    {
        $first = Courier::factory()->create(['code' => null]);
        $second = Courier::factory()->create(['code' => null]);

        $this->assertMatchesRegularExpression('/^KUR-[A-Z0-9]{8}$/', $first->code);
        $this->assertMatchesRegularExpression('/^KUR-[A-Z0-9]{8}$/', $second->code);
        $this->assertNotSame($first->code, $second->code);
    }

    public function test_courier_normalizes_provided_code_to_uppercase(): void
    {
        $courier = Courier::factory()->create(['code' => '  kur-9988  ']);

        $this->assertSame('KUR-9988', $courier->code);
    }

    public function test_courier_casts_level_vehicle_type_and_is_active(): void
    {
        $courier = Courier::factory()->create([
            'level' => 3,
            'vehicle_type' => 'van',
            'is_active' => 0,
        ]);

        $this->assertInstanceOf(CourierLevel::class, $courier->level);
        $this->assertSame(CourierLevel::REGULAR, $courier->level);
        $this->assertInstanceOf(VehicleType::class, $courier->vehicle_type);
        $this->assertSame(VehicleType::VAN, $courier->vehicle_type);
        $this->assertFalse($courier->is_active);
    }

    public function test_model_scopes_search_filter_and_sort_accurately(): void
    {
        $target = Courier::factory()->create([
            'name' => 'Budiono Hadi Agung',
            'level' => 2,
            'created_at' => now()->subDays(3),
        ]);

        $other = Courier::factory()->create([
            'name' => 'Budi Santoso',
            'level' => 3,
            'created_at' => now()->subDay(),
        ]);

        Courier::factory()->create([
            'name' => 'Agung Wijaya',
            'level' => 4,
            'created_at' => now(),
        ]);

        $searched = Courier::query()->search('budi agung')->pluck('id')->all();
        $this->assertSame([$target->id], $searched);

        $filtered = Courier::query()->filterByLevels([2, 3])->applySort('created_at', 'desc')->pluck('id')->all();
        $this->assertSame([$other->id, $target->id], $filtered);
    }
}
