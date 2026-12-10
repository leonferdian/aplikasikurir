<?php

namespace Tests\Unit;

use App\Enums\CourierLevel;
use PHPUnit\Framework\TestCase;

class CourierLevelTest extends TestCase
{
    public function test_courier_levels_cover_one_through_five(): void
    {
        $this->assertSame([1, 2, 3, 4, 5], CourierLevel::values());
        $this->assertCount(5, CourierLevel::cases());
    }

    public function test_every_courier_level_has_a_non_empty_label(): void
    {
        foreach (CourierLevel::cases() as $level) {
            $label = $level->label();

            $this->assertNotEmpty($label);
            $this->assertStringContainsString((string) $level->value, $label);
        }
    }
}
