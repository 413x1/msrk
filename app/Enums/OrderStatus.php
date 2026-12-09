<?php

namespace App\Enums;

enum OrderStatus: string
{
    case MenungguBukti = 'menunggu_bukti';
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case Diverifikasi = 'diverifikasi';
    case Ditolak = 'ditolak';
    case Kedaluwarsa = 'kedaluwarsa';

    public function label(): string
    {
        return match ($this) {
            self::MenungguBukti => 'Menunggu bukti',
            self::MenungguVerifikasi => 'Menunggu verifikasi',
            self::Diverifikasi => 'Diverifikasi',
            self::Ditolak => 'Ditolak',
            self::Kedaluwarsa => 'Kedaluwarsa',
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
