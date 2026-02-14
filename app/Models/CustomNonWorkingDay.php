<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class CustomNonWorkingDay extends Model
{
    protected $fillable = [
        'date',
        'description',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    /**
     * Get all non-working days for a specific month
     */
    public static function getForMonth(int $year, int $month): array
    {
        return self::whereYear('date', $year)
            ->whereMonth('date', $month)
            ->orderBy('date')
            ->get()
            ->pluck('date')
            ->map(fn($date) => $date->format('Y-m-d'))
            ->toArray();
    }

    /**
     * Check if a specific date is a non-working day
     */
    public static function isNonWorkingDay(Carbon $date): bool
    {
        return self::whereDate('date', $date->format('Y-m-d'))->exists();
    }

    /**
     * Add or update a non-working day
     */
    public static function addDay(string $date, ?string $description = null): self
    {
        return self::updateOrCreate(
            ['date' => $date],
            ['description' => $description]
        );
    }

    /**
     * Remove a non-working day
     */
    public static function removeDay(string $date): bool
    {
        return self::whereDate('date', $date)->delete() > 0;
    }
}
