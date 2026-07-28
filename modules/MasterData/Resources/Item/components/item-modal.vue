<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Sparkles } from 'lucide-vue-next';
import { FormField } from '@/components/ui/FormField';
import { Input } from '@/components/ui/Input';
import { FormModal } from '@/components/ui/Modal';
import { Select } from '@/components/ui/Select';
import { Switch } from '@/components/ui/Switch';
import { Textarea } from '@/components/ui/Textarea';
import { parseMoneyInput } from '../../format';
import type { CategoryOption, ItemRow, SelectOption, UnitOption } from '../../types';

const props = defineProps<{
    modelValue: boolean;
    item: ItemRow | null;
    itemTypes: SelectOption[];
    categories: CategoryOption[];
    units: UnitOption[];
    /** Kode yang sudah disiapkan backend untuk item baru — lihat ItemRepository::nextCode(). */
    nextCode: string;
}>();

const emit = defineEmits<{ 'update:modelValue': [v: boolean] }>();

const { t } = useI18n();

const blank = {
    code: '',
    name: '',
    type: 'material',
    item_category_id: null as number | null,
    unit_id: null as number | null,
    base_price: '',
    specification: '',
    is_active: true,
};

const form = useForm({ ...blank });

// Harga dikirim sebagai string bernilai angka; pemisah ribuan dibuang dulu
// supaya server menerima format yang bisa diurai (ADR-002).
form.transform((data) => ({ ...data, base_price: parseMoneyInput(String(data.base_price ?? '')) }));

const isEditing = computed(() => Boolean(props.item));

const typeOptions = computed(() =>
    props.itemTypes.map((option) => ({ label: option.label, value: option.value })),
);

const categoryOptions = computed(() => [
    { label: t('master.noCategory'), value: '' },
    ...props.categories.map((category) => ({ label: category.name, value: String(category.id) })),
]);

const unitOptions = computed(() => [
    { label: t('master.noUnit'), value: '' },
    ...props.units.map((unit) => ({ label: `${unit.code} — ${unit.name}`, value: String(unit.id) })),
]);

watch(
    () => props.modelValue,
    (open) => {
        if (!open) return;
        form.clearErrors();

        if (!props.item) {
            Object.assign(form, { ...blank, code: props.nextCode });
            return;
        }

        Object.assign(form, {
            ...blank,
            ...props.item,
            base_price: props.item.base_price ?? '',
        });
    },
);

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => emit('update:modelValue', false),
    };

    if (props.item) {
        form.put(`/master/items/${props.item.id}`, options);
        return;
    }
    form.post('/master/items', options);
}
</script>

<template>
    <FormModal
        :model-value="modelValue"
        :title="isEditing ? t('master.items.edit') : t('master.items.create')"
        :description="t('master.items.description')"
        size="xl"
        :processing="form.processing"
        @update:model-value="(v) => emit('update:modelValue', v)"
        @submit="submit"
        @cancel="emit('update:modelValue', false)"
    >
        <div class="grid gap-3.5 sm:grid-cols-2">
            <FormField :label="t('master.code')" :error="form.errors.code" required>
                <Input v-model="form.code" readonly placeholder="MAT-001">
                    <template #suffix><Sparkles class="h-4 w-4 text-[var(--brand-soft-fg)]" /></template>
                </Input>
            </FormField>
            <FormField :label="t('master.type')" :error="form.errors.type" required>
                <Select v-model="form.type" :options="typeOptions" />
            </FormField>

            <FormField :label="t('master.name')" :error="form.errors.name" required class="sm:col-span-2">
                <Input v-model="form.name" placeholder="Bata ringan 10 cm" />
            </FormField>

            <FormField :label="t('master.category')" :error="form.errors.item_category_id">
                <Select
                    :model-value="form.item_category_id ? String(form.item_category_id) : ''"
                    :options="categoryOptions"
                    searchable
                    @update:model-value="(v) => (form.item_category_id = v ? Number(v) : null)"
                />
            </FormField>
            <FormField :label="t('master.unit')" :error="form.errors.unit_id">
                <Select
                    :model-value="form.unit_id ? String(form.unit_id) : ''"
                    :options="unitOptions"
                    searchable
                    @update:model-value="(v) => (form.unit_id = v ? Number(v) : null)"
                />
            </FormField>

            <FormField
                :label="t('master.basePrice')"
                :hint="t('master.basePriceHint')"
                :error="form.errors.base_price"
                class="sm:col-span-2"
            >
                <Input v-model="form.base_price" placeholder="177084" />
            </FormField>

            <FormField :label="t('master.specification')" :error="form.errors.specification" class="sm:col-span-2">
                <Textarea v-model="form.specification" :rows="2" />
            </FormField>

            <FormField :label="t('master.status')">
                <label class="inline-flex cursor-pointer items-center gap-2">
                    <Switch v-model="form.is_active" />
                    <span class="text-sm">{{ form.is_active ? t('common.active') : t('common.inactive') }}</span>
                </label>
            </FormField>
        </div>
    </FormModal>
</template>
