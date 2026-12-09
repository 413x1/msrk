<?php

namespace App\Enums;

enum TimerMode: string
{
    case PerSubtest = 'per_subtest';
    case Overall = 'overall';

    public function label(): string
    {
        return match ($this) {
            self::PerSubtest => 'Per subtes',
            self::Overall => 'Keseluruhan',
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
