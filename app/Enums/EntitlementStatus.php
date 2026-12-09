<?php

namespace App\Enums;

enum EntitlementStatus: string
{
    case Aktif = 'aktif';
    case Habis = 'habis';
    case Ditutup = 'ditutup';

    public function label(): string
    {
        return match ($this) {
            self::Aktif => 'Aktif',
            self::Habis => 'Habis',
            self::Ditutup => 'Ditutup',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $c) => ['value' => $c->value, 'label' => $c->label()], self::cases());
    }
}
