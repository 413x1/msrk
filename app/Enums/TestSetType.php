<?php

namespace App\Enums;

enum TestSetType: string
{
    case Kuis = 'kuis';
    case Tryout = 'tryout';
    case Test = 'test';

    public function label(): string
    {
        return match ($this) {
            self::Kuis => 'Kuis',
            self::Tryout => 'Tryout',
            self::Test => 'Test',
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
