<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppLayout from '@/layouts/AppLayout.vue';
import PageHeader from '@/components/shared/PageHeader.vue';
import InvoiceForm from './components/InvoiceForm.vue';

defineProps<{ units: string[]; nextCode: string }>();

const { t } = useI18n();
</script>

<template>
    <Head :title="t('invoices.create')" />
    <AppLayout>
        <div class="space-y-5">
            <PageHeader
                :title="t('invoices.create')"
                :description="t('invoices.createDescription')"
                :breadcrumbs="[{ label: t('invoices.title'), href: '/invoices' }, { label: t('common.create') }]"
            />

            <InvoiceForm :units="units" :next-code="nextCode" />
        </div>
    </AppLayout>
</template>
