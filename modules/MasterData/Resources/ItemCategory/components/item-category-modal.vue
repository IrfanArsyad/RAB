<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { FormField } from '@/components/ui/FormField';
import { Input } from '@/components/ui/Input';
import { FormModal } from '@/components/ui/Modal';
import { Switch } from '@/components/ui/Switch';
import { Textarea } from '@/components/ui/Textarea';
import type { ItemCategoryRow } from '../../types';

const props = defineProps<{
    modelValue: boolean;
    category: ItemCategoryRow | null;
}>();

const emit = defineEmits<{ 'update:modelValue': [v: boolean] }>();

const { t } = useI18n();

const blank = {
    code: '',
    name: '',
    description: '',
    order: 0,
    is_active: true,
};

const form = useForm({ ...blank });

const isEditing = computed(() => Boolean(props.category));

watch(
    () => props.modelValue,
    (open) => {
        if (!open) return;
        form.clearErrors();
        Object.assign(form, props.category ? { ...blank, ...props.category } : blank);
    },
);

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => emit('update:modelValue', false),
    };

    if (props.category) {
        form.put(`/master/item-categories/${props.category.id}`, options);
        return;
    }
    form.post('/master/item-categories', options);
}
</script>

<template>
    <FormModal
        :model-value="modelValue"
        :title="isEditing ? t('master.itemCategories.edit') : t('master.itemCategories.create')"
        :description="t('master.itemCategories.description')"
        size="md"
        :processing="form.processing"
        @update:model-value="(v) => emit('update:modelValue', v)"
        @submit="submit"
        @cancel="emit('update:modelValue', false)"
    >
        <div class="grid gap-3.5 sm:grid-cols-2">
            <FormField :label="t('master.code')" :error="form.errors.code" required>
                <Input v-model="form.code" placeholder="STRUKTUR" />
            </FormField>
            <FormField :label="t('master.name')" :error="form.errors.name" required>
                <Input v-model="form.name" placeholder="Pekerjaan Struktur" />
            </FormField>
            <FormField :label="t('master.description')" :error="form.errors.description" class="sm:col-span-2">
                <Textarea v-model="form.description" :rows="2" />
            </FormField>
            <FormField :label="t('master.order')" :error="form.errors.order">
                <Input v-model="form.order" type="number" />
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
