<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronRight, Folder } from 'lucide-vue-next';
import type { ModuleNode } from '@/types';
import { cn } from '@/lib/utils';
import { resolveIcon } from '@/lib/icon';
import { useNavLabel } from '@/composables/useNavLabel';

const props = defineProps<{ node: ModuleNode; collapsed: boolean; depth?: number }>();
const page = usePage();
const { moduleLabel } = useNavLabel();
const label = computed(() => moduleLabel(props.node.name, props.node.label));

const currentPath = computed(() => (page.url ?? ''));

const isActive = computed(() => {
    if (!props.node.url) return false;
    return currentPath.value === props.node.url || currentPath.value.startsWith(props.node.url + '/');
});

function containsActiveDescendant(node: ModuleNode): boolean {
    return (node.children ?? []).some((child) => {
        if (child.url && (currentPath.value === child.url || currentPath.value.startsWith(child.url + '/'))) {
            return true;
        }
        return containsActiveDescendant(child);
    });
}

// Grup dibuka otomatis kalau halaman aktif ada di dalamnya — layout di-remount
// tiap navigasi Inertia (bukan persistent layout), jadi state manual `open`
// akan selalu reset; deteksi dari route aktif yang tetap konsisten setelah remount.
const open = ref(containsActiveDescendant(props.node));

const Icon = computed(() => resolveIcon(props.node.icon, Folder));

const isLeaf = computed(() => !!props.node.url);
const padLeft = computed(() => (props.depth ?? 0) * 16);
</script>

<template>
    <li>
        <Link
            v-if="isLeaf"
            :href="node.url!"
            :prefetch="'hover'"
            :class="
                cn(
                    'group relative flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium',
                    'transition-[background-color,color] duration-[var(--duration-fast)] ease-[var(--ease-out)]',
                    isActive
                        ? 'bg-[var(--sidebar-item-active-bg)] text-[var(--sidebar-item-active-fg)] before:absolute before:left-0 before:top-2 before:bottom-2 before:w-[3px] before:rounded-r-full before:bg-[var(--brand-bg)]'
                        : 'text-[var(--sidebar-fg)] hover:bg-[var(--sidebar-item-hover)] hover:text-[var(--text-strong)]',
                )
            "
            :style="{ paddingLeft: padLeft + 12 + 'px' }"
        >
            <component :is="Icon" class="h-[18px] w-[18px] shrink-0" />
            <span v-if="!collapsed" class="truncate">{{ label }}</span>
        </Link>
        <button
            v-else
            type="button"
            :class="
                cn(
                    'group flex w-full items-center gap-3 rounded-md px-3 py-2 text-sm font-medium text-[var(--sidebar-fg)]',
                    'transition-[background-color,color] duration-[var(--duration-fast)] ease-[var(--ease-out)]',
                    'hover:bg-[var(--sidebar-item-hover)] hover:text-[var(--text-strong)]',
                )
            "
            :style="{ paddingLeft: padLeft + 12 + 'px' }"
            @click="open = !open"
        >
            <component :is="Icon" class="h-[18px] w-[18px] shrink-0" />
            <span v-if="!collapsed" class="truncate flex-1 text-left">{{ label }}</span>
            <ChevronRight
                v-if="!collapsed"
                :class="cn('h-3.5 w-3.5 transition-transform', open ? 'rotate-90' : '')"
            />
        </button>
        <ul v-if="!isLeaf && open && node.children?.length" class="mt-0.5 space-y-0.5">
            <SidebarItem
                v-for="child in node.children"
                :key="child.id"
                :node="child"
                :collapsed="collapsed"
                :depth="(depth ?? 0) + 1"
            />
        </ul>
    </li>
</template>
