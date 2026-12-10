<?php

namespace Database\Factories;

use App\Enums\CourierLevel;
use App\Enums\VehicleType;
use App\Models\Courier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Courier>
 */
class CourierFactory extends Factory
{
    protected $model = Courier::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $cities = [
            'Jakarta Selatan',
            'Jakarta Pusat',
            'Bandung',
            'Surabaya',
            'Semarang',
            'Yogyakarta',
            'Medan',
            'Makassar',
            'Denpasar',
            'Tangerang',
        ];

        $platePrefix = fake()->randomElement(['B', 'D', 'L', 'H', 'AB', 'N']);
        $plateSuffix = strtoupper(fake()->lexify('???'));

        return [
            'code' => 'KUR-'.strtoupper(fake()->unique()->bothify('??####')),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '08'.fake()->unique()->numerify('##########'),
            'level' => fake()->randomElement(CourierLevel::cases()),
            'vehicle_type' => fake()->randomElement(VehicleType::cases()),
            'vehicle_plate' => sprintf('%s %d %s', $platePrefix, fake()->numberBetween(1000, 9999), $plateSuffix),
            'address' => fake()->streetAddress(),
            'city' => fake()->randomElement($cities),
            'is_active' => true,
        ];
    }

    public function level(int|CourierLevel $level): static
    {
        $resolved = $level instanceof CourierLevel ? $level : CourierLevel::from($level);

        return $this->state(fn (array $attributes): array => [
            'level' => $resolved,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
