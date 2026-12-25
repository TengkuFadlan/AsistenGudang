<?php

namespace App\Enums;

enum ItemCondition: string
{
    case Good = 'good';
    case MinorDamage = 'minor_damage';
    case MajorDamage = 'major_damage';
    case TotalDamage = 'total_damage';

    public function label(): string
    {
        return match ($this) {
            self::Good => 'Baik',
            self::MinorDamage => 'Rusak Ringan',
            self::MajorDamage => 'Rusak Berat',
            self::TotalDamage => 'Rusak Total',
        };
    }

    public function isException(): bool
    {
        return $this !== self::Good;
    }
}
