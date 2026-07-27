import { describe, expect, it } from 'vitest';
import { amountOf, numberOf, toLetter, toRoman, useInvoiceTree } from './composables/useInvoiceTree';
import { summarize } from './summary';
import { flattenForView } from './view';
import type { InvoiceNode } from './types';

function node(partial: Partial<InvoiceNode> & Pick<InvoiceNode, 'uid' | 'type'>): InvoiceNode {
    return {
        id: null,
        label: '',
        volume: null,
        unit: null,
        unit_price: null,
        note: null,
        children: [],
        ...partial,
    };
}

/** Kategori berisi satu item dan satu sub-kelompok, plus satu item lepas. */
function sampleTree(): InvoiceNode[] {
    return [
        node({
            uid: 'c1',
            type: 'category',
            label: 'Pekerjaan Persiapan',
            children: [
                node({ uid: 'i1', type: 'item', label: 'Pembersihan Lokasi', volume: 20, unit: 'm2', unit_price: 30848 }),
                node({
                    uid: 'g1',
                    type: 'group',
                    label: 'Pondasi Batu Kali',
                    children: [node({ uid: 'i2', type: 'item', label: 'Pasangan Batu Kali', volume: 2, unit: 'm3', unit_price: 500000 })],
                }),
            ],
        }),
        node({ uid: 'i3', type: 'item', label: 'Mob & Demob Alat', volume: 1, unit: 'ls', unit_price: 2000000 }),
    ];
}

describe('penomoran', () => {
    it('mengubah angka jadi romawi', () => {
        expect(toRoman(1)).toBe('I');
        expect(toRoman(4)).toBe('IV');
        expect(toRoman(9)).toBe('IX');
        expect(toRoman(14)).toBe('XIV');
    });

    it('mengubah angka jadi huruf kolom', () => {
        expect(toLetter(1)).toBe('A');
        expect(toLetter(26)).toBe('Z');
        expect(toLetter(27)).toBe('AA');
    });

    it('menomori tiap tipe dengan urutannya sendiri', () => {
        const siblings = [
            node({ uid: 'a', type: 'item' }),
            node({ uid: 'b', type: 'group' }),
            node({ uid: 'c', type: 'item' }),
            node({ uid: 'd', type: 'group' }),
        ];

        expect(numberOf(siblings, 0)).toBe('1');
        expect(numberOf(siblings, 1)).toBe('A');
        expect(numberOf(siblings, 2)).toBe('2');
        expect(numberOf(siblings, 3)).toBe('B');
    });
});

describe('perhitungan pohon', () => {
    it('menjumlah nilai anak ke induknya', () => {
        const [category] = sampleTree();

        expect(amountOf(category!)).toBe(1_616_960);
        expect(amountOf(category!.children[1]!)).toBe(1_000_000);
    });

    it('menghitung subtotal seluruh akar', () => {
        const tree = useInvoiceTree(sampleTree());

        expect(tree.subtotal.value).toBe(3_616_960);
        expect(tree.count.value).toBe(5);
    });
});

describe('operasi pohon', () => {
    it('menambah anak dan menolak anak di bawah item', () => {
        const tree = useInvoiceTree(sampleTree());
        const category = tree.nodes.value[0]!;

        expect(tree.addChild(category.uid, 'item')).not.toBeNull();
        expect(tree.addChild('i3', 'item')).toBeNull();
    });

    it('memindah urutan saudara', () => {
        const tree = useInvoiceTree(sampleTree());
        tree.move('i3', 'up');

        expect(tree.nodes.value.map((n) => n.uid)).toEqual(['i3', 'c1']);
    });

    it('menghapus simpul beserta keturunannya', () => {
        const tree = useInvoiceTree(sampleTree());
        tree.remove('c1');

        expect(tree.count.value).toBe(1);
    });

    it('duplikat memakai uid baru', () => {
        const tree = useInvoiceTree(sampleTree());
        tree.duplicate('c1');

        const uids = tree.nodes.value.map((n) => n.uid);
        expect(new Set(uids).size).toBe(uids.length);
        expect(tree.subtotal.value).toBe(5_233_920);
    });
});

describe('payload', () => {
    it('meratakan pohon jadi daftar datar dengan parent_uid', () => {
        const tree = useInvoiceTree(sampleTree());
        const payload = tree.toPayload();

        expect(payload).toHaveLength(5);
        expect(payload.find((r) => r.uid === 'i2')?.parent_uid).toBe('g1');
        expect(payload.find((r) => r.uid === 'c1')?.parent_uid).toBeNull();
        // Kategori & kelompok tidak membawa angka kolom item.
        expect(payload.find((r) => r.uid === 'c1')?.unit_price).toBeNull();
    });
});

describe('baris tampilan', () => {
    it('menyisipkan baris subtotal setelah tiap induk', () => {
        const rows = flattenForView(sampleTree());

        expect(rows.map((r) => r.kind)).toEqual(['node', 'node', 'node', 'node', 'subtotal', 'subtotal', 'node']);
        expect(rows[4]!.amount).toBe(1_000_000);
        expect(rows[5]!.amount).toBe(1_616_960);
    });
});

describe('ringkasan total', () => {
    it('menerapkan diskon persen lalu PPN', () => {
        expect(summarize(3_616_960, 'percent', 10, 11)).toEqual({
            subtotal: 3_616_960,
            discountAmount: 361_696,
            taxAmount: 358_079.04,
            total: 3_613_343.04,
        });
    });

    it('membatasi diskon maksimal sebesar subtotal', () => {
        const totals = summarize(1_000, 'amount', 99_999, 0);

        expect(totals.discountAmount).toBe(1_000);
        expect(totals.total).toBe(0);
    });

    it('memperlakukan nilai kosong sebagai nol', () => {
        expect(summarize(1_000, 'amount', null, null).total).toBe(1_000);
    });
});
