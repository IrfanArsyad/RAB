<script setup lang="ts">
import { computed, inject } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    ChevronDown,
    ChevronUp,
    Copy,
    CornerDownRight,
    FolderPlus,
    MoreVertical,
    Plus,
    Trash2,
} from 'lucide-vue-next';
import { Button } from '@/components/ui/Button';
import { DropdownMenu, DropdownMenuItem, DropdownMenuSeparator } from '@/components/ui/DropdownMenu';
import CellInput from './CellInput.vue';
import CellNumber from './CellNumber.vue';
import { amountOf, InvoiceTreeKey, numberOf } from '../composables/useInvoiceTree';
import { formatMoney } from '../format';
import type { InvoiceNode } from '../types';

/**
 * Satu baris builder + seluruh keturunannya (komponen memanggil dirinya
 * sendiri). Kategori dan sub-kelompok menutup diri dengan baris subtotal,
 * meniru format RAB cetak.
 */
const props = defineProps<{
    node: InvoiceNode;
    siblings: InvoiceNode[];
    index: number;
    depth: number;
    unitListId: string;
}>();

const tree = inject(InvoiceTreeKey);
const { t } = useI18n();

const isItem = computed(() => props.node.type === 'item');
const isCategory = computed(() => props.node.type === 'category');
const number = computed(() => numberOf(props.siblings, props.index));
const amount = computed(() => amountOf(props.node));

const labelPlaceholder = computed(() => {
    if (isCategory.value) return t('invoices.placeholderCategory');
    return props.node.type === 'group' ? t('invoices.placeholderGroup') : t('invoices.placeholderItem');
});

const subtotalLabel = computed(() => {
    const label = props.node.label || t('invoices.unnamed');
    return isCategory.value
        ? t('invoices.categorySubtotal', { number: number.value, label })
        : t('invoices.groupSubtotal', { label });
});

const rowClass = computed(() => {
    if (isCategory.value) return 'inv-row inv-row--category';
    return props.node.type === 'group' ? 'inv-row inv-row--group' : 'inv-row';
});

const canMoveUp = computed(() => props.index > 0);
const canMoveDown = computed(() => props.index < props.siblings.length - 1);

function set<K extends keyof InvoiceNode>(key: K, value: InvoiceNode[K]): void {
    tree?.setField(props.node.uid, key, value);
}
</script>

<template>
    <tr :class="rowClass">
        <td class="inv-col-no">{{ number }}</td>
        <td class="inv-col-label" :style="{ paddingLeft: `${8 + depth * 20}px` }">
            <CellInput
                :model-value="node.label"
                :bold="!isItem"
                :uppercase="isCategory"
                :placeholder="labelPlaceholder"
                @update:model-value="set('label', $event)"
            />
        </td>

        <template v-if="isItem">
            <td class="inv-col-vol">
                <CellNumber
                    :model-value="node.volume"
                    :decimals="2"
                    placeholder="0"
                    @update:model-value="set('volume', $event)"
                />
            </td>
            <td class="inv-col-unit">
                <CellInput
                    :model-value="node.unit"
                    :list="unitListId"
                    :placeholder="t('invoices.unitShort')"
                    class="text-center"
                    @update:model-value="set('unit', $event)"
                />
            </td>
            <td class="inv-col-price">
                <CellNumber
                    :model-value="node.unit_price"
                    placeholder="0"
                    @update:model-value="set('unit_price', $event)"
                />
            </td>
            <td class="inv-col-amount">{{ formatMoney(amount) }}</td>
        </template>
        <td v-else colspan="4" />

        <td class="inv-col-actions">
            <DropdownMenu align="end">
                <template #trigger>
                    <Button variant="ghost" size="icon-xs" :aria-label="t('invoices.rowActions')">
                        <MoreVertical class="h-3.5 w-3.5" />
                    </Button>
                </template>

                <template v-if="!isItem">
                    <DropdownMenuItem @click="tree?.addChild(node.uid, 'item')">
                        <CornerDownRight class="h-4 w-4" /> {{ t('invoices.addChildItem') }}
                    </DropdownMenuItem>
                    <DropdownMenuItem @click="tree?.addChild(node.uid, 'group')">
                        <FolderPlus class="h-4 w-4" /> {{ t('invoices.addChildGroup') }}
                    </DropdownMenuItem>
                    <DropdownMenuSeparator />
                </template>

                <DropdownMenuItem @click="tree?.addSibling(node.uid, 'item')">
                    <Plus class="h-4 w-4" /> {{ t('invoices.insertItem') }}
                </DropdownMenuItem>
                <DropdownMenuItem v-if="!isCategory" @click="tree?.addSibling(node.uid, 'group')">
                    <FolderPlus class="h-4 w-4" /> {{ t('invoices.insertGroup') }}
                </DropdownMenuItem>
                <DropdownMenuItem v-else @click="tree?.addSibling(node.uid, 'category')">
                    <FolderPlus class="h-4 w-4" /> {{ t('invoices.insertCategory') }}
                </DropdownMenuItem>

                <DropdownMenuSeparator />
                <DropdownMenuItem :disabled="!canMoveUp" @click="tree?.move(node.uid, 'up')">
                    <ChevronUp class="h-4 w-4" /> {{ t('invoices.moveUp') }}
                </DropdownMenuItem>
                <DropdownMenuItem :disabled="!canMoveDown" @click="tree?.move(node.uid, 'down')">
                    <ChevronDown class="h-4 w-4" /> {{ t('invoices.moveDown') }}
                </DropdownMenuItem>
                <DropdownMenuItem @click="tree?.duplicate(node.uid)">
                    <Copy class="h-4 w-4" /> {{ t('invoices.duplicate') }}
                </DropdownMenuItem>

                <DropdownMenuSeparator />
                <DropdownMenuItem variant="destructive" @click="tree?.remove(node.uid)">
                    <Trash2 class="h-4 w-4" /> {{ t('invoices.removeRow') }}
                </DropdownMenuItem>
            </DropdownMenu>
        </td>
    </tr>

    <InvoiceRow
        v-for="(child, childIndex) in node.children"
        :key="child.uid"
        :node="child"
        :siblings="node.children"
        :index="childIndex"
        :depth="depth + 1"
        :unit-list-id="unitListId"
    />

    <tr v-if="!isItem && node.children.length > 0" class="inv-row inv-subtotal" :class="isCategory ? 'inv-subtotal--category' : ''">
        <td />
        <td colspan="4" class="inv-subtotal-label">{{ subtotalLabel }}</td>
        <td class="inv-col-amount">{{ formatMoney(amount) }}</td>
        <td />
    </tr>
</template>
