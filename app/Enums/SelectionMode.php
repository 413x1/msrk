<?php

namespace App\Enums;

enum SelectionMode: string
{
    case Random = 'random';
    case FixedShuffled = 'fixed_shuffled';

    public function label(): string
    {
        return match ($this) {
            self::Random => 'Acak dari bank soal',
            self::FixedShuffled => 'Soal tetap, urutan diacak',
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
