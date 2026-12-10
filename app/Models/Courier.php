<?php

namespace App\Models;

use App\Enums\CourierLevel;
use App\Enums\VehicleType;
use Database\Factories\CourierFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Courier extends Model
{
    /** @use HasFactory<CourierFactory> */
    use HasFactory;

    public const MIN_LEVEL = 1;

    public const MAX_LEVEL = 5;

    public const DEFAULT_PER_PAGE = 15;

    public const MAX_PER_PAGE = 100;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'email',
        'phone',
        'level',
        'vehicle_type',
        'vehicle_plate',
        'address',
        'city',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => CourierLevel::class,
            'vehicle_type' => VehicleType::class,
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Courier $courier): void {
            if (empty($courier->code)) {
                $courier->code = static::generateUniqueCode();
            } else {
                $courier->code = strtoupper(trim($courier->code));
            }
        });

        static::updating(function (Courier $courier): void {
            if ($courier->isDirty('code') && ! empty($courier->code)) {
                $courier->code = strtoupper(trim($courier->code));
            }
        });
    }

    /**
     * Generate a unique uppercase courier code (e.g. KUR-A1B2C3D4).
     */
    public static function generateUniqueCode(): string
    {
        do {
            $code = 'KUR-'.Str::upper(Str::random(8));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    /**
     * Multi-word, case-insensitive partial search on courier name.
     *
     * Example: "budi agung" matches "Budiono Hadi Agung".
     */
    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        $trimmed = trim((string) $search);

        if ($trimmed === '') {
            return $query;
        }

        $tokens = preg_split('/\s+/', $trimmed, -1, PREG_SPLIT_NO_EMPTY);

        if (empty($tokens)) {
            return $query;
        }

        return $query->where(function (Builder $subQuery) use ($tokens): void {
            foreach ($tokens as $token) {
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($token));
                $subQuery->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", ['%'.$escaped.'%']);
            }
        });
    }

    /**
     * Filter couriers by one or more levels (1-5).
     *
     * @param  array<int, int>  $levels
     */
    public function scopeFilterByLevels(Builder $query, array $levels): Builder
    {
        if (empty($levels)) {
            return $query;
        }

        return $query->whereIn('level', $levels);
    }

    /**
     * Sort couriers by name (default ASC) or registration date (created_at, default DESC).
     */
    public function scopeApplySort(Builder $query, string $sortBy = 'name', ?string $sortDir = null): Builder
    {
        $column = $sortBy === 'registered_at' ? 'created_at' : $sortBy;

        if (! in_array($column, ['name', 'created_at'], true)) {
            $column = 'name';
        }

        $normalizedDir = $sortDir !== null ? strtolower($sortDir) : null;
        $direction = in_array($normalizedDir, ['asc', 'desc'], true)
            ? $normalizedDir
            : ($column === 'created_at' ? 'desc' : 'asc');

        return $query->orderBy($column, $direction)->orderBy('id', $direction);
    }
}
