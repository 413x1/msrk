<?php

namespace App\Enums;

enum ContentStatus: string
{
    case Draf = 'draf';
    case Menunggu = 'menunggu';
    case Terbit = 'terbit';
    case Ditolak = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Menunggu => 'Menunggu',
            self::Terbit => 'Terbit',
            self::Ditolak => 'Ditolak',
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
