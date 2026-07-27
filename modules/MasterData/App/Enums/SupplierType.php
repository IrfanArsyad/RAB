<?php

declare(strict_types=1);

namespace Modules\MasterData\App\Enums;

/**
 * Ketiganya sama-sama pihak yang kita bayar, dengan data identik, tapi
 * perlakuan dokumennya berbeda: pemasok ditagih lewat invoice pembelian,
 * subkontraktor lewat SPK berjenjang termin, mandor lewat upah borongan.
 */
enum SupplierType: string
{
    case Supplier = 'supplier';
    case Subcontractor = 'subcontractor';
    case Foreman = 'foreman';

    public function label(): string
    {
        return match ($this) {
            self::Supplier => 'Pemasok',
            self::Subcontractor => 'Subkontraktor',
            self::Foreman => 'Mandor',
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
