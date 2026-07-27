export interface SelectOption {
    value: string;
    label: string;
}

export interface UnitRow {
    id: number;
    code: string;
    name: string;
    description: string | null;
    order: number;
    is_active: boolean;
}

export interface ItemCategoryRow {
    id: number;
    code: string;
    name: string;
    description: string | null;
    order: number;
    is_active: boolean;
}

export interface CustomerRow {
    id: number;
    code: string;
    name: string;
    type: string;
    npwp: string | null;
    contact_person: string | null;
    phone: string | null;
    email: string | null;
    address: string | null;
    city: string | null;
    payment_term_days: number;
    notes: string | null;
    is_active: boolean;
}

export interface SupplierRow extends CustomerRow {
    bank_name: string | null;
    bank_account: string | null;
    bank_account_name: string | null;
}

export interface ItemRow {
    id: number;
    code: string;
    name: string;
    type: string;
    item_category_id: number | null;
    unit_id: number | null;
    /** String, bukan number — rupiah tidak pernah melewati float (ADR-002). */
    base_price: string;
    specification: string | null;
    is_active: boolean;
    category: { id: number; name: string } | null;
    unit: { id: number; code: string; name: string } | null;
}

export interface CategoryOption {
    id: number;
    name: string;
}

export interface UnitOption {
    id: number;
    code: string;
    name: string;
}
