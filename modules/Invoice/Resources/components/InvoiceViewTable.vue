<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { formatMoney, formatVolume } from '../format';
import { flattenForView } from '../view';
import type { InvoiceNode, ViewRow } from '../types';

/** Tabel rincian baca-saja — dipakai halaman detail dan halaman cetak. */
const props = defineProps<{ items: InvoiceNode[] }>();

const { t } = useI18n();

const rows = computed(() => flattenForView(props.items));

function rowClass(row: ViewRow): string {
    if (row.kind === 'subtotal') {
        return row.type === 'category' ? 'inv-row inv-subtotal inv-subtotal--category' : 'inv-row inv-subtotal';
    }
    if (row.type === 'category') return 'inv-row inv-row--category';
    return row.type === 'group' ? 'inv-row inv-row--group' : 'inv-row';
}

function subtotalLabel(row: ViewRow): string {
    const label = row.label || t('invoices.unnamed');
    return row.type === 'category'
        ? t('invoices.categorySubtotal', { number: row.number, label })
        : t('invoices.groupSubtotal', { label });
}

function labelClass(row: ViewRow): string {
    if (row.type === 'category') return 'font-semibold uppercase';
    return row.type === 'group' ? 'font-semibold' : '';
}
</script>

<template>
    <table class="inv-table inv-table--view">
        <thead>
            <tr>
                <th class="inv-col-no">{{ t('invoices.colNo') }}</th>
                <th class="inv-col-label">{{ t('invoices.colLabel') }}</th>
                <th class="inv-col-vol">{{ t('invoices.colVolume') }}</th>
                <th class="inv-col-unit">{{ t('invoices.colUnit') }}</th>
                <th class="inv-col-price">{{ t('invoices.colPrice') }}</th>
                <th class="inv-col-amount">{{ t('invoices.colAmount') }}</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="row in rows" :key="row.key" :class="rowClass(row)">
                <template v-if="row.kind === 'subtotal'">
                    <td class="inv-col-no" />
                    <td colspan="4" class="inv-subtotal-label">{{ subtotalLabel(row) }}</td>
                    <td class="inv-col-amount">{{ formatMoney(row.amount) }}</td>
                </template>

                <template v-else>
                    <td class="inv-col-no">{{ row.number }}</td>
                    <td class="inv-col-label" :style="{ paddingLeft: `${8 + row.depth * 20}px` }">
                        <span :class="labelClass(row)">{{ row.label }}</span>
                    </td>

                    <template v-if="row.type === 'item'">
                        <td class="inv-col-vol">{{ formatVolume(row.volume) }}</td>
                        <td class="inv-col-unit">{{ row.unit }}</td>
                        <td class="inv-col-price">{{ formatMoney(row.unit_price) }}</td>
                        <td class="inv-col-amount">{{ formatMoney(row.amount) }}</td>
                    </template>
                    <td v-else colspan="4" />
                </template>
            </tr>
        </tbody>
    </table>
</template>
