<?php

namespace App\Enums;

enum ScoringMode: string
{
    case SingleKey = 'single_key';
    case PerOption = 'per_option';

    public function label(): string
    {
        return match ($this) {
            self::SingleKey => 'Satu kunci benar',
            self::PerOption => 'Skor per pilihan',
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
