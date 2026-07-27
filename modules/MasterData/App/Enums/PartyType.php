<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Enums;

/**
 * Bentuk badan lawan transaksi. Menentukan identitas pajak yang dipakai:
 * badan memakai NPWP perusahaan, perorangan memakai NIK/NPWP pribadi.
 */
enum PartyType: string
{
    case Company = 'company';
    case Individual = 'individual';

    public function label(): string
    {
        return match ($this) {
            self::Company => 'Badan Usaha',
            self::Individual => 'Perorangan',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $c): array => ['value' => $c->value, 'label' => $c->label()], self::cases());
    }
}
