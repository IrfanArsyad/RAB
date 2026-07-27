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
    <div class="inv-summary space-y-2.5 rounded-xl border border-[var(--border-subtle)] bg-[var(--surface-raised)] p-4 shadow-[var(--shadow-xs)]">
        <div class="flex items-center justify-between gap-4 text-sm">
            <span class="text-[var(--text-muted)]">{{ t('invoices.subtotal') }}</span>
            <span class="font-medium tabular-nums text-[var(--text-strong)]">{{ formatMoney(totals.subtotal) }}</span>
        </div>

        <div class="flex items-center justify-between gap-4 text-sm">
            <span class="text-[var(--text-muted)]">{{ t('invoices.discount') }}</span>
            <div v-if="editable" class="flex items-center gap-1.5">
                <Select
                    class="!h-8 !w-16"
                    :model-value="discountType"
                    :options="discountOptions"
                    @update:model-value="emit('update:discountType', $event as DiscountType)"
                />
                <Input
                    class="!h-8 w-28 text-right"
                    type="text"
                    :model-value="discountValue ?? ''"
                    placeholder="0"
                    @update:model-value="emit('update:discountValue', toNumber($event))"
                />
            </div>
            <span v-else class="tabular-nums text-[var(--text-default)]">
                {{ discountType === 'percent' ? `${discountValue ?? 0}%` : formatMoney(discountValue) }}
            </span>
        </div>

        <div v-if="totals.discountAmount > 0" class="flex items-center justify-between gap-4 text-sm">
            <span class="text-[var(--text-muted)]">{{ t('invoices.discountAmount') }}</span>
            <span class="tabular-nums text-[var(--status-danger-fg)]">− {{ formatMoney(totals.discountAmount) }}</span>
        </div>

        <div class="flex items-center justify-between gap-4 text-sm">
            <span class="text-[var(--text-muted)]">{{ t('invoices.tax') }}</span>
            <div v-if="editable" class="flex items-center gap-1.5">
                <Input
                    class="!h-8 w-20 text-right"
                    type="text"
                    :model-value="taxPercent ?? ''"
                    placeholder="0"
                    @update:model-value="emit('update:taxPercent', toNumber($event))"
                />
                <span class="text-sm text-[var(--text-muted)]">%</span>
            </div>
            <span v-else class="tabular-nums text-[var(--text-default)]">{{ taxPercent ?? 0 }}%</span>
        </div>

        <div v-if="totals.taxAmount > 0" class="flex items-center justify-between gap-4 text-sm">
            <span class="text-[var(--text-muted)]">{{ t('invoices.taxAmount') }}</span>
            <span class="tabular-nums text-[var(--text-default)]">{{ formatMoney(totals.taxAmount) }}</span>
        </div>

        <div class="flex items-center justify-between gap-4 border-t border-[var(--border-subtle)] pt-3">
            <span class="text-sm font-semibold text-[var(--text-strong)]">{{ t('invoices.total') }}</span>
            <span class="text-lg font-semibold tabular-nums text-[var(--text-strong)]">
                Rp {{ formatMoney(totals.total) }}
            </span>
        </div>
    </div>
</template>
