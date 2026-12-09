<?php

namespace App\Enums;

enum FileKind: string
{
    case Image = 'image';
    case Pdf = 'pdf';

    public function label(): string
    {
        return match ($this) {
            self::Image => 'Gambar',
            self::Pdf => 'PDF',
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
