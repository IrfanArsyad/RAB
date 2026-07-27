/** Format angka gaya Indonesia: titik ribuan, koma desimal. */
export function formatNumber(value: number | null | undefined, decimals = 0): string {
    if (value === null || value === undefined || Number.isNaN(value)) return '';
    return new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    }).format(value);
}

/** Nilai rupiah tanpa simbol — kolom tabel RAB sudah diberi label "(Rp)". */
export function formatMoney(value: number | null | undefined): string {
    if (value === null || value === undefined || Number.isNaN(value)) return '-';
    return formatNumber(value, 0);
}

/** Volume boleh pecahan (mis. 40,69) — tampilkan 2 desimal bila ada. */
export function formatVolume(value: number | null | undefined): string {
    if (value === null || value === undefined || Number.isNaN(value)) return '';
    return formatNumber(value, Number.isInteger(value) ? 0 : 2);
}

/** Kebalikan formatNumber: "1.234,56" → 1234.56. */
export function parseNumber(text: string): number | null {
    const cleaned = text
        .replace(/\s/g, '')
        .replace(/\./g, '')
        .replace(',', '.')
        .replace(/[^\d.-]/g, '');

    if (cleaned === '' || cleaned === '-' || cleaned === '.') return null;

    const parsed = Number(cleaned);
    return Number.isNaN(parsed) ? null : parsed;
}

export function formatDate(value: string | null | undefined): string {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '-';
    return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }).format(date);
}
