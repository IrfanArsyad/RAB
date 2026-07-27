<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Building2, CalendarDays, MapPin, Pencil, Printer, Trash2, User } from 'lucide-vue-next';
import { useI18n } from 'vue-i18n';
import { Button } from '@/components/ui/Button';
import { Card, CardContent } from '@/components/ui/Card';
import AppLayout from '@/layouts/AppLayout.vue';
import PageHeader from '@/components/shared/PageHeader.vue';
import { useConfirm } from '@/composables/useConfirm';
import { usePermission } from '@/composables/usePermission';
import InvoiceSummary from './components/InvoiceSummary.vue';
import InvoiceViewTable from './components/InvoiceViewTable.vue';
import { formatDate } from './format';
import type { InvoiceDetail } from './types';

const props = defineProps<{ invoice: InvoiceDetail }>();

const { t } = useI18n();
const { can } = usePermission();
const { confirm } = useConfirm();

async function hapus(): Promise<void> {
    const ok = await confirm({
        title: t('invoices.deleteTitle'),
        message: t('invoices.deleteConfirm', { code: props.invoice.code }),
        variant: 'destructive',
        confirmLabel: t('common.delete'),
    });
    if (!ok) return;
    router.delete(`/invoices/${props.invoice.id}`);
}
</script>

<template>
    <Head :title="invoice.code" />
    <AppLayout>
        <div class="invoice-page space-y-5">
            <PageHeader
                :title="invoice.title"
                :breadcrumbs="[{ label: t('invoices.title'), href: '/invoices' }, { label: invoice.code }]"
            >
                <template #actions>
                    <Button as="a" :href="`/invoices/${invoice.id}/print`" variant="outline">
                        <Printer class="h-4 w-4" /> {{ t('invoices.actionPrint') }}
                    </Button>
                    <Button v-if="can('update', 'invoice')" as="link" :href="`/invoices/${invoice.id}/edit`" variant="outline">
                        <Pencil class="h-4 w-4" /> {{ t('common.edit') }}
                    </Button>
                    <Button v-if="can('delete', 'invoice')" variant="destructive" @click="hapus">
                        <Trash2 class="h-4 w-4" /> {{ t('common.delete') }}
                    </Button>
                </template>
            </PageHeader>

            <Card>
                <CardContent class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="space-y-1">
                        <p class="text-xs text-[var(--text-muted)]">{{ t('invoices.fieldCode') }}</p>
                        <p class="flex items-center gap-1.5 font-mono text-sm font-medium text-[var(--text-strong)]">
                            <Building2 class="h-3.5 w-3.5 text-[var(--text-muted)]" /> {{ invoice.code }}
                        </p>
                    </div>
                    <div class="space-y-1">
                        <p class="text-xs text-[var(--text-muted)]">{{ t('invoices.fieldClient') }}</p>
                        <p class="flex items-center gap-1.5 text-sm text-[var(--text-strong)]">
                            <User class="h-3.5 w-3.5 text-[var(--text-muted)]" /> {{ invoice.client_name || '-' }}
                        </p>
                    </div>
                    <div class="space-y-1">
                        <p class="text-xs text-[var(--text-muted)]">{{ t('invoices.fieldLocation') }}</p>
                        <p class="flex items-center gap-1.5 text-sm text-[var(--text-strong)]">
                            <MapPin class="h-3.5 w-3.5 text-[var(--text-muted)]" /> {{ invoice.location || '-' }}
                        </p>
                    </div>
                    <div class="space-y-1">
                        <p class="text-xs text-[var(--text-muted)]">{{ t('invoices.fieldDate') }}</p>
                        <p class="flex items-center gap-1.5 text-sm text-[var(--text-strong)]">
                            <CalendarDays class="h-3.5 w-3.5 text-[var(--text-muted)]" /> {{ formatDate(invoice.issue_date) }}
                        </p>
                    </div>
                    <div v-if="invoice.client_address" class="space-y-1 sm:col-span-2 lg:col-span-4">
                        <p class="text-xs text-[var(--text-muted)]">{{ t('invoices.fieldClientAddress') }}</p>
                        <p class="text-sm whitespace-pre-line text-[var(--text-strong)]">{{ invoice.client_address }}</p>
                    </div>
                </CardContent>
            </Card>

            <div class="overflow-hidden rounded-xl border border-[var(--border-subtle)] bg-[var(--surface-raised)] shadow-[var(--shadow-xs)]">
                <div class="border-b border-[var(--border-subtle)] px-4 py-3">
                    <h2 class="text-sm font-semibold text-[var(--text-strong)]">{{ t('invoices.builderTitle') }}</h2>
                </div>
                <div class="overflow-x-auto">
                    <InvoiceViewTable :items="invoice.items" />
                </div>
            </div>

            <div class="grid gap-5 lg:grid-cols-[1fr_360px]">
                <div class="hidden lg:block" />
                <InvoiceSummary
                    :subtotal="invoice.subtotal"
                    :discount-type="invoice.discount_type"
                    :discount-value="invoice.discount_value"
                    :tax-percent="invoice.tax_percent"
                />
            </div>
        </div>
    </AppLayout>
</template>
