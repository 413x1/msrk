<?php

namespace App\Enums;

enum TextFormat: string
{
    case Rich = 'rich';
    case Latex = 'latex';

    public function label(): string
    {
        return match ($this) {
            self::Rich => 'Editor biasa',
            self::Latex => 'LaTeX (gaya Overleaf)',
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
