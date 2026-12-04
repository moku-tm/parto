<?php
declare(strict_types=1);

namespace App\Services;

final class Levels
{
    public const ORDER = ['green' => 0, 'yellow' => 1, 'orange' => 2, 'red' => 3];

    public static function electricity(float $load, float $capacity): string
    {
        $r = $capacity > 0 ? $load / $capacity : 1;
        return match (true) {
            $r < 0.80 => 'green',
            $r < 0.90 => 'yellow',
            $r < 0.97 => 'orange',
            default   => 'red',
        };
    }

    public static function gas(float $index): string
    {
        return match (true) {
            $index >= 85 => 'green',
            $index >= 72 => 'yellow',
            $index >= 58 => 'orange',
            default      => 'red',
        };
    }

    public static function air(int $aqi): string
    {
        return match (true) {
            $aqi <= 50  => 'green',
            $aqi <= 100 => 'yellow',
            $aqi <= 150 => 'orange',
            default     => 'red',
        };
    }

    public static function worst(string ...$levels): string
    {
        $worst = 'green';
        foreach ($levels as $l) {
            if ((self::ORDER[$l] ?? 0) > self::ORDER[$worst]) {
                $worst = $l;
            }
        }
        return $worst;
    }
}
