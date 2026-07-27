/**
 * Uang datang dari server sebagai string berskala tetap ("1257523.00") — lihat
 * ADR-002. Frontend hanya memformatnya untuk tampilan, tidak pernah
 * mengubahnya jadi number lalu menyimpannya kembali.
 */
export function formatMoney(value: string | null | undefined): string {
    if (value === null || value === undefined || value === '') return '—';

    const [whole, fraction = ''] = value.split('.');
    const sign = whole?.startsWith('-') ? '-' : '';
    const digits = (whole ?? '0').replace('-', '');

    const grouped = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    // Sen hanya ditampilkan kalau memang bukan nol — rupiah lazimnya bulat.
    const cents = fraction.replace(/0+$/, '');

    return cents === '' ? `${sign}${grouped}` : `${sign}${grouped},${cents}`;
}

/** Buang pemisah ribuan dari isian pengguna sebelum dikirim ke server. */
export function parseMoneyInput(value: string): string {
    const cleaned = value.trim();
    if (cleaned === '') return '';

    if (cleaned.includes(',')) {
        return cleaned.replace(/\./g, '').replace(',', '.');
    }

    return cleaned.split('.').length > 2 ? cleaned.replace(/\./g, '') : cleaned;
}
