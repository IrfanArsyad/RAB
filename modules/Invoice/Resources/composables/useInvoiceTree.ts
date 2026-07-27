import { computed, ref, type InjectionKey, type Ref } from 'vue';
import type { InvoiceNode, InvoiceNodePayload, InvoiceNodeType } from '../types';

let uidCounter = 0;

function nextUid(): string {
    uidCounter += 1;
    return `n${uidCounter}-${Math.random().toString(36).slice(2, 8)}`;
}

/** I, II, III, ... untuk kategori. */
export function toRoman(value: number): string {
    const table: Array<[number, string]> = [
        [1000, 'M'],
        [900, 'CM'],
        [500, 'D'],
        [400, 'CD'],
        [100, 'C'],
        [90, 'XC'],
        [50, 'L'],
        [40, 'XL'],
        [10, 'X'],
        [9, 'IX'],
        [5, 'V'],
        [4, 'IV'],
        [1, 'I'],
    ];

    let rest = value;
    let out = '';
    for (const [num, sym] of table) {
        while (rest >= num) {
            out += sym;
            rest -= num;
        }
    }
    return out || String(value);
}

/** A, B, ... Z, AA, AB, ... untuk sub-kelompok. */
export function toLetter(value: number): string {
    let rest = value;
    let out = '';
    while (rest > 0) {
        const mod = (rest - 1) % 26;
        out = String.fromCharCode(65 + mod) + out;
        rest = Math.floor((rest - mod) / 26);
    }
    return out || String(value);
}

/**
 * Nomor tampilan sebuah simpul: dihitung terhadap saudara bertipe sama saja,
 * sehingga kategori memakai angka romawi, sub-kelompok huruf, dan baris
 * pekerjaan angka arab — persis format RAB pada umumnya.
 */
export function numberOf(siblings: InvoiceNode[], index: number): string {
    const node = siblings[index];
    if (!node) return '';

    let ordinal = 0;
    for (let i = 0; i <= index; i += 1) {
        if (siblings[i]?.type === node.type) ordinal += 1;
    }

    if (node.type === 'category') return toRoman(ordinal);
    if (node.type === 'group') return toLetter(ordinal);
    return String(ordinal);
}

export function createNode(type: InvoiceNodeType, label = ''): InvoiceNode {
    return {
        uid: nextUid(),
        id: null,
        type,
        label,
        volume: null,
        unit: null,
        unit_price: null,
        note: null,
        children: [],
    };
}

/** Nilai sebuah simpul: hasil kali untuk item, jumlah anak untuk induk. */
export function amountOf(node: InvoiceNode): number {
    if (node.type === 'item') {
        return round2((node.volume ?? 0) * (node.unit_price ?? 0));
    }
    return round2(node.children.reduce((sum, child) => sum + amountOf(child), 0));
}

export function round2(value: number): number {
    return Math.round((value + Number.EPSILON) * 100) / 100;
}

function cloneNode(node: InvoiceNode, keepId: boolean): InvoiceNode {
    return {
        ...node,
        uid: keepId ? node.uid : nextUid(),
        id: keepId ? node.id : null,
        children: node.children.map((child) => cloneNode(child, keepId)),
    };
}

export function useInvoiceTree(initial: InvoiceNode[] = []) {
    const nodes: Ref<InvoiceNode[]> = ref(initial.map((n) => cloneNode(n, true)));

    /** Daftar saudara tempat `uid` berada, beserta indeksnya. */
    function locate(uid: string): { siblings: InvoiceNode[]; index: number } | null {
        function walk(list: InvoiceNode[]): { siblings: InvoiceNode[]; index: number } | null {
            const index = list.findIndex((n) => n.uid === uid);
            if (index !== -1) return { siblings: list, index };
            for (const node of list) {
                const found = walk(node.children);
                if (found) return found;
            }
            return null;
        }
        return walk(nodes.value);
    }

    function find(uid: string): InvoiceNode | null {
        const located = locate(uid);
        return located ? (located.siblings[located.index] ?? null) : null;
    }

    function addRoot(type: InvoiceNodeType): InvoiceNode {
        const node = createNode(type);
        nodes.value.push(node);
        return node;
    }

    function addChild(parentUid: string, type: InvoiceNodeType): InvoiceNode | null {
        const parent = find(parentUid);
        if (!parent || parent.type === 'item') return null;
        const node = createNode(type);
        parent.children.push(node);
        return node;
    }

    /** Sisipkan baris baru tepat di bawah `uid`, sejajar dengannya. */
    function addSibling(uid: string, type: InvoiceNodeType): InvoiceNode | null {
        const located = locate(uid);
        if (!located) return null;
        const node = createNode(type);
        located.siblings.splice(located.index + 1, 0, node);
        return node;
    }

    function duplicate(uid: string): InvoiceNode | null {
        const located = locate(uid);
        const source = located?.siblings[located.index];
        if (!located || !source) return null;
        const copy = cloneNode(source, false);
        located.siblings.splice(located.index + 1, 0, copy);
        return copy;
    }

    function remove(uid: string): void {
        const located = locate(uid);
        if (!located) return;
        located.siblings.splice(located.index, 1);
    }

    function move(uid: string, direction: 'up' | 'down'): void {
        const located = locate(uid);
        if (!located) return;
        const target = direction === 'up' ? located.index - 1 : located.index + 1;
        if (target < 0 || target >= located.siblings.length) return;
        const [node] = located.siblings.splice(located.index, 1);
        if (node) located.siblings.splice(target, 0, node);
    }

    const subtotal = computed(() => round2(nodes.value.reduce((sum, node) => sum + amountOf(node), 0)));

    const count = computed(() => {
        function walk(list: InvoiceNode[]): number {
            return list.reduce((total, node) => total + 1 + walk(node.children), 0);
        }
        return walk(nodes.value);
    });

    /** Ratakan pohon jadi daftar datar untuk dikirim ke backend. */
    function toPayload(): InvoiceNodePayload[] {
        const out: InvoiceNodePayload[] = [];

        function walk(list: InvoiceNode[], parentUid: string | null): void {
            list.forEach((node, position) => {
                const isItem = node.type === 'item';
                out.push({
                    uid: node.uid,
                    parent_uid: parentUid,
                    type: node.type,
                    position,
                    label: node.label,
                    volume: isItem ? node.volume : null,
                    unit: isItem ? node.unit : null,
                    unit_price: isItem ? node.unit_price : null,
                    note: node.note,
                });
                walk(node.children, node.uid);
            });
        }

        walk(nodes.value, null);
        return out;
    }

    function reset(next: InvoiceNode[]): void {
        nodes.value = next.map((n) => cloneNode(n, true));
    }

    /**
     * Semua perubahan sel lewat sini, bukan `v-model` langsung ke prop simpul —
     * komponen baris hanya membaca prop, penulisan tetap satu pintu di pohon.
     */
    function setField<K extends keyof InvoiceNode>(uid: string, key: K, value: InvoiceNode[K]): void {
        const node = find(uid);
        if (node) node[key] = value;
    }

    return {
        nodes,
        subtotal,
        count,
        find,
        setField,
        addRoot,
        addChild,
        addSibling,
        duplicate,
        remove,
        move,
        toPayload,
        reset,
    };
}

export type InvoiceTreeApi = ReturnType<typeof useInvoiceTree>;

export const InvoiceTreeKey: InjectionKey<InvoiceTreeApi> = Symbol('invoice-tree');
