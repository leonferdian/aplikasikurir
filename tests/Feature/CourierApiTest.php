<?php

namespace Tests\Feature;

use App\Enums\CourierLevel;
use App\Enums\VehicleType;
use App\Models\Courier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourierApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_couriers_sorted_by_name_by_default(): void
    {
        Courier::factory()->create(['name' => 'Zainal Abidin']);
        Courier::factory()->create(['name' => 'Ahmad Fauzi']);
        Courier::factory()->create(['name' => 'Dewi Lestari']);
        Courier::factory()->count(15)->create();

        $response = $this->getJson('/api/couriers');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'code',
                        'name',
                        'email',
                        'phone',
                        'level',
                        'level_label',
                        'vehicle_type',
                        'vehicle_plate',
                        'address',
                        'city',
                        'is_active',
                        'created_at',
                        'updated_at',
                    ],
                ],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'from', 'last_page', 'per_page', 'to', 'total'],
            ])
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', 18)
            ->assertJsonCount(15, 'data');

        $names = array_column($response->json('data'), 'name');
        $sortedNames = $names;
        natcasesort($sortedNames);

        // Verify strict SQL alphabetical ascending order by comparing adjacent names
        for ($i = 1; $i < count($names); $i++) {
            $this->assertLessThanOrEqual(0, strcmp($names[$i - 1], $names[$i]));
        }
    }

    public function test_index_supports_custom_pagination_and_preserves_query_string(): void
    {
        Courier::factory()->count(12)->sequence(
            fn ($sequence) => ['name' => sprintf('Courier %02d', $sequence->index + 1), 'level' => 2]
        )->create();

        $response = $this->getJson('/api/couriers?level=2&per_page=5&page=2');

        $response->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.total', 12)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0.name', 'Courier 06');

        $this->assertStringContainsString('level=2', (string) $response->json('links.next'));
        $this->assertStringContainsString('per_page=5', (string) $response->json('links.next'));
    }

    public function test_index_can_override_default_sort_by_registration_date(): void
    {
        $oldest = Courier::factory()->create([
            'name' => 'Charlie',
            'created_at' => now()->subDays(5),
        ]);

        $middle = Courier::factory()->create([
            'name' => 'Alpha',
            'created_at' => now()->subDays(2),
        ]);

        $newest = Courier::factory()->create([
            'name' => 'Bravo',
            'created_at' => now(),
        ]);

        // Default when sorting by registration date is newest first (desc)
        $descResponse = $this->getJson('/api/couriers?sort_by=created_at');
        $descResponse->assertOk();
        $this->assertSame(
            [$newest->id, $middle->id, $oldest->id],
            array_column($descResponse->json('data'), 'id')
        );

        // Explicit ascending registration date (oldest first)
        $ascResponse = $this->getJson('/api/couriers?sort_by=created_at&sort_dir=asc');
        $ascResponse->assertOk();
        $this->assertSame(
            [$oldest->id, $middle->id, $newest->id],
            array_column($ascResponse->json('data'), 'id')
        );

        // Alias ?sort=created_at also works
        $aliasResponse = $this->getJson('/api/couriers?sort=created_at');
        $aliasResponse->assertOk();
        $this->assertSame(
            [$newest->id, $middle->id, $oldest->id],
            array_column($aliasResponse->json('data'), 'id')
        );
    }

    public function test_index_supports_multi_word_search_matching_budiono_hadi_agung(): void
    {
        $match = Courier::factory()->create(['name' => 'Budiono Hadi Agung']);
        Courier::factory()->create(['name' => 'Budi Santoso']);
        Courier::factory()->create(['name' => 'Agung Wijaya']);
        Courier::factory()->create(['name' => 'Citra Kirana']);

        $response = $this->getJson('/api/couriers?search=budi+agung');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id)
            ->assertJsonPath('data.0.name', 'Budiono Hadi Agung');

        // Case-insensitive and reversed token order
        $reversedResponse = $this->getJson('/api/couriers?search=AGUNG+BUDI');
        $reversedResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);

        // SQL wildcards are escaped safely and do not match arbitrary names
        $wildcardResponse = $this->getJson('/api/couriers?search=%25_%25');
        $wildcardResponse->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_index_filters_couriers_by_multiple_levels(): void
    {
        $level1 = Courier::factory()->level(1)->create(['name' => 'Andi']);
        $level2 = Courier::factory()->level(2)->create(['name' => 'Budi']);
        $level3 = Courier::factory()->level(3)->create(['name' => 'Candra']);
        $level4 = Courier::factory()->level(4)->create(['name' => 'Dedi']);
        $level5 = Courier::factory()->level(5)->create(['name' => 'Eka']);

        $response = $this->getJson('/api/couriers?level=2,3');

        $response->assertOk()
            ->assertJsonCount(2, 'data');

        $this->assertSame(
            [$level2->id, $level3->id],
            array_column($response->json('data'), 'id')
        );

        $singleLevel = $this->getJson('/api/couriers?level=5');
        $singleLevel->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $level5->id);
    }

    public function test_index_combines_search_level_filter_sort_and_pagination(): void
    {
        $olderMatch = Courier::factory()->level(2)->create([
            'name' => 'Budiono Hadi Agung',
            'created_at' => now()->subDays(4),
        ]);

        $newerMatch = Courier::factory()->level(3)->create([
            'name' => 'Agung Budiman',
            'created_at' => now()->subDay(),
        ]);

        Courier::factory()->level(1)->create(['name' => 'Budi Agung Level 1']);
        Courier::factory()->level(2)->create(['name' => 'Budi Santoso']);

        $response = $this->getJson('/api/couriers?search=budi+agung&level=2,3&sort_by=created_at&sort_dir=asc&per_page=5');

        $response->assertOk()
            ->assertJsonCount(2, 'data');

        $this->assertSame(
            [$olderMatch->id, $newerMatch->id],
            array_column($response->json('data'), 'id')
        );
    }

    public function test_index_rejects_invalid_query_parameters(): void
    {
        $this->getJson('/api/couriers?level=0,6')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['levels.0', 'levels.1']);

        $this->getJson('/api/couriers?level=abc')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['levels.0']);

        $this->getJson('/api/couriers?sort_by=invalid_col')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sort_by']);
    }

    public function test_show_returns_all_data_for_a_courier(): void
    {
        $courier = Courier::factory()->create([
            'code' => 'KUR-778899',
            'name' => 'Budiono Hadi Agung',
            'email' => 'budiono@example.com',
            'phone' => '081299988877',
            'level' => CourierLevel::SENIOR,
            'vehicle_type' => VehicleType::VAN,
            'vehicle_plate' => 'B 8899 JKT',
            'address' => 'Jl. Thamrin No. 5',
            'city' => 'Jakarta Pusat',
            'is_active' => true,
        ]);

        $response = $this->getJson("/api/couriers/{$courier->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $courier->id)
            ->assertJsonPath('data.code', 'KUR-778899')
            ->assertJsonPath('data.name', 'Budiono Hadi Agung')
            ->assertJsonPath('data.email', 'budiono@example.com')
            ->assertJsonPath('data.phone', '081299988877')
            ->assertJsonPath('data.level', 4)
            ->assertJsonPath('data.level_label', 'Level 4 - Senior')
            ->assertJsonPath('data.vehicle_type', 'van')
            ->assertJsonPath('data.vehicle_plate', 'B 8899 JKT')
            ->assertJsonPath('data.address', 'Jl. Thamrin No. 5')
            ->assertJsonPath('data.city', 'Jakarta Pusat')
            ->assertJsonPath('data.is_active', true);

        $this->getJson('/api/couriers/999999')
            ->assertNotFound();
    }

    public function test_store_validates_and_persists_new_courier_in_database(): void
    {
        $payload = [
            'code' => 'kur-1001',
            'name' => 'Hendra Wijaya',
            'email' => 'Hendra.Wijaya@Example.COM',
            'phone' => '081355566677',
            'level' => 3,
            'vehicle_type' => 'motorcycle',
            'vehicle_plate' => 'B 5566 XYZ',
            'address' => 'Jl. Kemang Raya No. 21',
            'city' => 'Jakarta Selatan',
            'is_active' => true,
        ];

        $response = $this->postJson('/api/couriers', $payload);

        $response->assertCreated()
            ->assertJsonPath('message', 'Courier created successfully.')
            ->assertJsonPath('data.code', 'KUR-1001')
            ->assertJsonPath('data.name', 'Hendra Wijaya')
            ->assertJsonPath('data.email', 'hendra.wijaya@example.com')
            ->assertJsonPath('data.level', 3);

        $this->assertDatabaseHas('couriers', [
            'code' => 'KUR-1001',
            'name' => 'Hendra Wijaya',
            'email' => 'hendra.wijaya@example.com',
            'phone' => '081355566677',
            'level' => 3,
            'vehicle_type' => 'motorcycle',
            'city' => 'Jakarta Selatan',
            'is_active' => 1,
        ]);
    }

    public function test_store_auto_generates_code_when_omitted(): void
    {
        $response = $this->postJson('/api/couriers', [
            'name' => 'Dewi Sartika',
            'email' => 'dewi@example.com',
            'phone' => '081211122233',
            'level' => 2,
            'vehicle_type' => 'car',
        ]);

        $response->assertCreated();
        $generatedCode = $response->json('data.code');

        $this->assertMatchesRegularExpression('/^KUR-[A-Z0-9]{8}$/', $generatedCode);
        $this->assertDatabaseHas('couriers', [
            'code' => $generatedCode,
            'email' => 'dewi@example.com',
        ]);
    }

    public function test_store_fails_validation_for_invalid_inputs_and_does_not_persist(): void
    {
        $existing = Courier::factory()->create([
            'code' => 'KUR-EXIST1',
            'email' => 'existing@example.com',
            'phone' => '081100001111',
        ]);

        // Missing required fields
        $this->postJson('/api/couriers', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'phone', 'level', 'vehicle_type']);

        // Invalid level (< 1 and > 5), email, phone, vehicle_type, duplicate code
        $this->postJson('/api/couriers', [
            'code' => $existing->code,
            'name' => 'A',
            'email' => 'not-an-email',
            'phone' => 'abc',
            'level' => 6,
            'vehicle_type' => 'helicopter',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['code', 'name', 'email', 'phone', 'level', 'vehicle_type']);

        $this->postJson('/api/couriers', [
            'name' => 'Valid Name',
            'email' => $existing->email,
            'phone' => $existing->phone,
            'level' => 0,
            'vehicle_type' => 'motorcycle',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'phone', 'level']);

        $this->assertDatabaseCount('couriers', 1);
    }

    public function test_update_validates_and_saves_changes_to_database(): void
    {
        $courier = Courier::factory()->create([
            'code' => 'KUR-OLD1',
            'name' => 'Nama Lama',
            'email' => 'lama@example.com',
            'phone' => '081200001111',
            'level' => 1,
            'vehicle_type' => 'bicycle',
            'city' => 'Bandung',
            'is_active' => true,
        ]);

        // Full PUT update
        $putResponse = $this->putJson("/api/couriers/{$courier->id}", [
            'code' => 'KUR-NEW1',
            'name' => 'Nama Baru',
            'email' => 'baru@example.com',
            'phone' => '081200002222',
            'level' => 5,
            'vehicle_type' => 'truck',
            'vehicle_plate' => 'D 9900 ABC',
            'address' => 'Jl. Dago No. 1',
            'city' => 'Surabaya',
            'is_active' => false,
        ]);

        $putResponse->assertOk()
            ->assertJsonPath('message', 'Courier updated successfully.')
            ->assertJsonPath('data.code', 'KUR-NEW1')
            ->assertJsonPath('data.level', 5);

        $this->assertDatabaseHas('couriers', [
            'id' => $courier->id,
            'code' => 'KUR-NEW1',
            'name' => 'Nama Baru',
            'email' => 'baru@example.com',
            'phone' => '081200002222',
            'level' => 5,
            'vehicle_type' => 'truck',
            'city' => 'Surabaya',
            'is_active' => 0,
        ]);

        // Partial PATCH update keeping own unique email/phone/code unchanged
        $patchResponse = $this->patchJson("/api/couriers/{$courier->id}", [
            'email' => 'baru@example.com',
            'level' => 4,
            'city' => 'Yogyakarta',
        ]);

        $patchResponse->assertOk()
            ->assertJsonPath('data.level', 4)
            ->assertJsonPath('data.city', 'Yogyakarta');

        $this->assertDatabaseHas('couriers', [
            'id' => $courier->id,
            'level' => 4,
            'city' => 'Yogyakarta',
        ]);
    }

    public function test_update_rejects_invalid_or_duplicate_data(): void
    {
        $first = Courier::factory()->create([
            'code' => 'KUR-FIRST',
            'email' => 'first@example.com',
            'phone' => '081211110001',
            'level' => 2,
        ]);

        $second = Courier::factory()->create([
            'code' => 'KUR-SECOND',
            'email' => 'second@example.com',
            'phone' => '081211110002',
            'level' => 3,
        ]);

        $this->putJson("/api/couriers/{$second->id}", [
            'code' => $first->code,
            'email' => $first->email,
            'phone' => $first->phone,
            'level' => 9,
            'vehicle_type' => 'spaceship',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['code', 'email', 'phone', 'level', 'vehicle_type']);

        $this->assertDatabaseHas('couriers', [
            'id' => $second->id,
            'code' => 'KUR-SECOND',
            'email' => 'second@example.com',
            'level' => 3,
        ]);

        $this->putJson('/api/couriers/999999', ['name' => 'Ghost'])
            ->assertNotFound();
    }

    public function test_destroy_deletes_courier_from_database(): void
    {
        $courier = Courier::factory()->create();

        $this->assertDatabaseHas('couriers', ['id' => $courier->id]);

        $response = $this->deleteJson("/api/couriers/{$courier->id}");

        $response->assertOk()
            ->assertJsonPath('message', 'Courier deleted successfully.');

        $this->assertDatabaseMissing('couriers', ['id' => $courier->id]);

        $this->getJson("/api/couriers/{$courier->id}")
            ->assertNotFound();

        $this->deleteJson('/api/couriers/999999')
            ->assertNotFound();
    }
}
