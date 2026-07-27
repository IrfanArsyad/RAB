import { round2 } from './composables/useInvoiceTree';
import type { DiscountType } from './types';

export interface InvoiceTotals {
    subtotal: number;
    discountAmount: number;
    taxAmount: number;
    total: number;
}

/**
 * Cerminan `InvoiceService::summarize()` di backend — dipakai supaya angka di
 * layar ikut berubah saat mengetik. Nilai yang disimpan tetap hasil hitung
 * server, jadi keduanya harus memakai rumus yang sama.
 */
export function summarize(
    subtotal: number,
    discountType: DiscountType,
    discountValue: number | null,
    taxPercent: number | null,
): InvoiceTotals {
    const value = discountValue ?? 0;
    const tax = taxPercent ?? 0;

    let discountAmount = discountType === 'percent' ? round2((subtotal * value) / 100) : round2(value);
    discountAmount = Math.max(0, Math.min(discountAmount, subtotal));

    const base = round2(subtotal - discountAmount);
    const taxAmount = round2((base * tax) / 100);

    return {
        subtotal: round2(subtotal),
        discountAmount,
        taxAmount,
        total: round2(base + taxAmount),
    };
}
