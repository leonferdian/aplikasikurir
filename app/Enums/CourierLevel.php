<?php

namespace App\Enums;

enum CourierLevel: int
{
    case BEGINNER = 1;
    case JUNIOR = 2;
    case REGULAR = 3;
    case SENIOR = 4;
    case MASTER = 5;

    public function label(): string
    {
        return match ($this) {
            self::BEGINNER => 'Level 1 - Beginner',
            self::JUNIOR => 'Level 2 - Junior',
            self::REGULAR => 'Level 3 - Regular',
            self::SENIOR => 'Level 4 - Senior',
            self::MASTER => 'Level 5 - Master',
        };
    }

    /**
     * @return list<int>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
