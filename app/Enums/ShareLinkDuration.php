<?php

namespace App\Enums;

use Carbon\CarbonInterface;

enum ShareLinkDuration: string
{
    case OneHour = '1h';
    case OneDay = '1d';
    case SevenDays = '7d';
    case ThirtyDays = '30d';

    /**
     * Human readable label for the dashboard select.
     */
    public function label(): string
    {
        return match ($this) {
            self::OneHour => '1 hour',
            self::OneDay => '1 day',
            self::SevenDays => '7 days',
            self::ThirtyDays => '30 days',
        };
    }

    /**
     * Add this duration to the given moment.
     */
    public function addTo(CarbonInterface $moment): CarbonInterface
    {
        return match ($this) {
            self::OneHour => $moment->copy()->addHour(),
            self::OneDay => $moment->copy()->addDay(),
            self::SevenDays => $moment->copy()->addDays(7),
            self::ThirtyDays => $moment->copy()->addDays(30),
        };
    }

    /**
     * Options for a frontend select.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $duration) => ['value' => $duration->value, 'label' => $duration->label()],
            self::cases(),
        );
    }
}
