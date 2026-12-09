<?php

namespace App\Enums;

enum AccessCategory: string
{
    case Gratis = 'gratis';
    case Satuan = 'satuan';
    case Bundling = 'bundling';
    case Bulanan = 'bulanan';
    case Tahunan = 'tahunan';

    public function label(): string
    {
        return match ($this) {
            self::Gratis => 'Gratis',
            self::Satuan => 'Satuan',
            self::Bundling => 'Bundling',
            self::Bulanan => 'Langganan bulanan',
            self::Tahunan => 'Langganan tahunan',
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
