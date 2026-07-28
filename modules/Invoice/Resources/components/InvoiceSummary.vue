<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Input } from '@/components/ui/Input';
import { Select } from '@/components/ui/Select';
import { formatMoney } from '../format';
import { summarize } from '../summary';
import type { DiscountType } from '../types';

/**
 * Panel total. Saat `editable`, kolom diskon & PPN bisa diubah dan seluruh
 * angka ikut berubah seketika memakai rumus yang sama dengan backend.
 */
const props = withDefaults(
    defineProps<{
        subtotal: number;
        discountType: DiscountType;
        discountValue: number | null;
        taxPercent: number | null;
        editable?: boolean;
    }>(),
    { editable: false },
);

const emit = defineEmits<{
    'update:discountType': [value: DiscountType];
    'update:discountValue': [value: number | null];
    'update:taxPercent': [value: number | null];
}>();

const { t } = useI18n();

const totals = computed(() =>
    summarize(props.subtotal, props.discountType, props.discountValue, props.taxPercent),
);

const discountOptions = [
    { label: 'Rp', value: 'amount' },
    { label: '%', value: 'percent' },
];

function toNumber(raw: string): number | null {
    if (raw.trim() === '') return null;
    const parsed = Number(raw.replace(',', '.'));
    return Number.isNaN(parsed) ? null : parsed;
}
</script>

<template>
    <div class="inv-summary grid grid-cols-[1fr_auto] items-center gap-x-4 gap-y-2.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--surface-raised)] p-4 text-sm shadow-[var(--shadow-xs)]">
        <span class="text-[var(--text-muted)]">{{ t('invoices.subtotal') }}</span>
        <span class="justify-self-end font-medium tabular-nums text-[var(--text-strong)]">{{ formatMoney(totals.subtotal) }}</span>

        <span class="text-[var(--text-muted)]">{{ t('invoices.discount') }}</span>
        <div v-if="editable" class="grid grid-cols-[4rem_7rem] justify-self-end gap-1.5">
            <Select
                class="!h-8 !w-16"
                :model-value="discountType"
                :options="discountOptions"
                @update:model-value="emit('update:discountType', $event as DiscountType)"
            />
            <Input
                class="!h-8 !pr-2 text-right"
                type="text"
                :model-value="discountValue ?? ''"
                placeholder="0"
                @update:model-value="emit('update:discountValue', toNumber($event))"
            />
        </div>
        <span v-else class="justify-self-end tabular-nums text-[var(--text-default)]">
            {{ discountType === 'percent' ? `${discountValue ?? 0}%` : formatMoney(discountValue) }}
        </span>

        <template v-if="totals.discountAmount > 0">
            <span class="text-[var(--text-muted)]">{{ t('invoices.discountAmount') }}</span>
            <span class="justify-self-end tabular-nums text-[var(--status-danger-fg)]">− {{ formatMoney(totals.discountAmount) }}</span>
        </template>

        <span class="text-[var(--text-muted)]">{{ t('invoices.tax') }}</span>
        <div v-if="editable" class="grid grid-cols-[4rem_7rem] justify-self-end gap-1.5">
            <span class="flex h-8 items-center justify-center rounded-md border border-[var(--border-default)] bg-[var(--surface-sunken)] text-xs text-[var(--text-muted)]">%</span>
            <Input
                class="!h-8 !pr-2 text-right"
                type="text"
                :model-value="taxPercent ?? ''"
                placeholder="0"
                @update:model-value="emit('update:taxPercent', toNumber($event))"
            />
        </div>
        <span v-else class="justify-self-end tabular-nums text-[var(--text-default)]">{{ taxPercent ?? 0 }}%</span>

        <template v-if="totals.taxAmount > 0">
            <span class="text-[var(--text-muted)]">{{ t('invoices.taxAmount') }}</span>
            <span class="justify-self-end tabular-nums text-[var(--text-default)]">{{ formatMoney(totals.taxAmount) }}</span>
        </template>

        <div class="col-span-2 border-t border-[var(--border-subtle)]" />

        <span class="font-semibold text-[var(--text-strong)]">{{ t('invoices.total') }}</span>
        <span class="justify-self-end text-lg font-semibold tabular-nums text-[var(--text-strong)]">
            Rp {{ formatMoney(totals.total) }}
        </span>
    </div>
</template>
