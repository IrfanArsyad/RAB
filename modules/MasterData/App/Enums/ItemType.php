<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Enums;

/**
 * Tiga yang pertama adalah pembentuk harga (nanti jadi komponen AHSP),
 * `Work` adalah item pekerjaan jadi yang muncul sebagai baris di RAB.
 */
enum ItemType: string
{
    case Material = 'material';
    case Labor = 'labor';
    case Equipment = 'equipment';
    case Work = 'work';

    public function label(): string
    {
        return match ($this) {
            self::Material => 'Bahan',
            self::Labor => 'Upah',
            self::Equipment => 'Alat',
            self::Work => 'Pekerjaan',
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
