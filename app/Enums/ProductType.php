<?php

namespace App\Enums;

enum ProductType: string
{
    case Single = 'single';
    case Bundle = 'bundle';
    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::Single => 'Satuan',
            self::Bundle => 'Bundling',
            self::Monthly => 'Langganan bulanan',
            self::Yearly => 'Langganan tahunan',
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
