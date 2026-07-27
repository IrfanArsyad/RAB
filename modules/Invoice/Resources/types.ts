export type InvoiceNodeType = 'category' | 'group' | 'item';

export type DiscountType = 'amount' | 'percent';

/** Simpul pohon rincian saat diedit di browser. */
export interface InvoiceNode {
    /** ID sementara sisi klien; jadi kunci relasi induk-anak saat submit. */
    uid: string;
    id: number | null;
    type: InvoiceNodeType;
    label: string;
    volume: number | null;
    unit: string | null;
    unit_price: number | null;
    note: string | null;
    children: InvoiceNode[];
}

/** Bentuk datar yang dikirim ke backend. */
export interface InvoiceNodePayload {
    uid: string;
    parent_uid: string | null;
    type: InvoiceNodeType;
    position: number;
    label: string;
    volume: number | null;
    unit: string | null;
    unit_price: number | null;
    note: string | null;
}

export interface InvoiceHeader {
    code: string;
    title: string;
    client_name: string | null;
    client_address: string | null;
    location: string | null;
    issue_date: string;
    discount_type: DiscountType;
    discount_value: number | null;
    tax_percent: number | null;
}

export interface InvoiceForm extends InvoiceHeader {
    items: InvoiceNodePayload[];
}

/** Payload invoice dari backend (show/edit/print). */
export interface InvoiceDetail extends InvoiceHeader {
    id: number;
    subtotal: number;
    discount_amount: number;
    tax_amount: number;
    total: number;
    created_by: string | null;
    created_at: string | null;
    items: InvoiceNode[];
}

/** Baris pada tabel daftar invoice. */
export interface InvoiceRow {
    id: number;
    code: string;
    title: string;
    client_name: string | null;
    location: string | null;
    issue_date: string | null;
    total: number;
    created_at: string | null;
}

/**
 * Baris siap render untuk tampilan baca-saja (detail & cetak). Pohon diratakan
 * lebih dulu supaya halaman cetak tidak bergantung pada komponen rekursif.
 */
export interface ViewRow {
    /** `subtotal` adalah baris sintetis penutup kategori/sub-kelompok. */
    kind: 'node' | 'subtotal';
    key: string;
    /** Nomor tampilan: I / A / 1 sesuai tipe dan urutan di antara saudaranya. */
    number: string;
    label: string;
    type: InvoiceNodeType;
    depth: number;
    volume: number | null;
    unit: string | null;
    unit_price: number | null;
    amount: number;
}
