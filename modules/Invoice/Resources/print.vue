<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ArrowLeft, Printer } from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/Button';
import InvoiceViewTable from './components/InvoiceViewTable.vue';
import { formatDate, formatMoney } from './format';
import { summarize } from './summary';
import type { InvoiceDetail } from './types';

/**
 * Halaman cetak: sengaja tanpa AppLayout supaya sidebar/topbar tidak ikut
 * ter-render. Tata letak kertas diatur `@media print` di assets/css/invoice.css.
 */
const props = defineProps<{
    invoice: InvoiceDetail;
    company: { name: string | null; tagline: string | null };
}>();

const { t } = useI18n();

const totals = computed(() =>
    summarize(
        props.invoice.subtotal,
        props.invoice.discount_type,
        props.invoice.discount_value,
        props.invoice.tax_percent,
    ),
);

function cetak(): void {
    window.print();
}
</script>

<template>
    <Head :title="t('invoices.printTitle', { code: invoice.code })" />

    <div class="inv-print-page">
        <div class="inv-print-toolbar">
            <Button as="link" :href="`/invoices/${invoice.id}`" variant="outline" size="sm">
                <ArrowLeft class="h-4 w-4" /> {{ t('common.backToList') }}
            </Button>
            <Button size="sm" @click="cetak">
                <Printer class="h-4 w-4" /> {{ t('invoices.printAction') }}
            </Button>
        </div>

        <article class="inv-sheet">
            <header class="inv-sheet-head">
                <h1 class="inv-sheet-brand">{{ company.name || t('invoices.title') }}</h1>
                <p v-if="company.tagline" class="inv-sheet-tagline">{{ company.tagline }}</p>
                <h2 class="inv-sheet-title">{{ t('invoices.printDocTitle') }}</h2>
                <p class="inv-sheet-subtitle">{{ invoice.title }}</p>
            </header>

            <dl class="inv-sheet-meta">
                <div>
                    <dt>{{ t('invoices.fieldCode') }}</dt>
                    <dd>{{ invoice.code }}</dd>
                </div>
                <div>
                    <dt>{{ t('invoices.fieldLocation') }}</dt>
                    <dd>{{ invoice.location || '-' }}</dd>
                </div>
                <div>
                    <dt>{{ t('invoices.fieldClient') }}</dt>
                    <dd>{{ invoice.client_name || '-' }}</dd>
                </div>
                <div>
                    <dt>{{ t('invoices.fieldDate') }}</dt>
                    <dd>{{ formatDate(invoice.issue_date) }}</dd>
                </div>
                <div v-if="invoice.client_address" class="inv-sheet-meta-wide">
                    <dt>{{ t('invoices.fieldClientAddress') }}</dt>
                    <dd>{{ invoice.client_address }}</dd>
                </div>
            </dl>

            <InvoiceViewTable :items="invoice.items" />

            <table class="inv-table inv-total-table">
                <tbody>
                    <tr>
                        <td class="inv-total-label">{{ t('invoices.subtotal') }}</td>
                        <td class="inv-col-amount">{{ formatMoney(totals.subtotal) }}</td>
                    </tr>
                    <tr v-if="totals.discountAmount > 0">
                        <td class="inv-total-label">
                            {{ t('invoices.discount') }}
                            <span v-if="invoice.discount_type === 'percent'">({{ invoice.discount_value }}%)</span>
                        </td>
                        <td class="inv-col-amount">− {{ formatMoney(totals.discountAmount) }}</td>
                    </tr>
                    <tr v-if="totals.taxAmount > 0">
                        <td class="inv-total-label">{{ t('invoices.tax') }} ({{ invoice.tax_percent }}%)</td>
                        <td class="inv-col-amount">{{ formatMoney(totals.taxAmount) }}</td>
                    </tr>
                    <tr class="inv-grand-total">
                        <td class="inv-total-label">{{ t('invoices.grandTotal') }}</td>
                        <td class="inv-col-amount">{{ formatMoney(totals.total) }}</td>
                    </tr>
                </tbody>
            </table>
        </article>
    </div>
</template>
