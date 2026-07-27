import { amountOf, numberOf } from './composables/useInvoiceTree';
import type { InvoiceNode, ViewRow } from './types';

/**
 * Ratakan pohon rincian menjadi daftar baris tabel, lengkap dengan baris
 * subtotal sintetis di akhir tiap kategori/sub-kelompok — bentuk yang sama
 * dipakai halaman detail maupun halaman cetak.
 */
export function flattenForView(nodes: InvoiceNode[], depth = 0): ViewRow[] {
    const rows: ViewRow[] = [];

    nodes.forEach((node, index) => {
        const number = numberOf(nodes, index);
        const amount = amountOf(node);

        rows.push({
            kind: 'node',
            key: node.uid,
            number,
            label: node.label,
            type: node.type,
            depth,
            volume: node.type === 'item' ? node.volume : null,
            unit: node.type === 'item' ? node.unit : null,
            unit_price: node.type === 'item' ? node.unit_price : null,
            amount,
        });

        if (node.children.length === 0) return;

        rows.push(...flattenForView(node.children, depth + 1));

        // Nomor & label simpul induk diteruskan apa adanya; teks subtotal
        // dirangkai di komponen supaya bisa diterjemahkan.
        rows.push({
            kind: 'subtotal',
            key: `${node.uid}-subtotal`,
            number,
            label: node.label,
            type: node.type,
            depth,
            volume: null,
            unit: null,
            unit_price: null,
            amount,
        });
    });

    return rows;
}
