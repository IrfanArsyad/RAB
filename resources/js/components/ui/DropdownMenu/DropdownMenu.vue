<script setup lang="ts">
import { nextTick, onMounted, onUnmounted, provide, ref, watch } from 'vue';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        align?: 'start' | 'end' | 'center';
        class?: string;
    }>(),
    { align: 'end' },
);

const open = ref(false);
const triggerRef = ref<HTMLElement | null>(null);
const menuRef = ref<HTMLElement | null>(null);
const position = ref({ top: 0, left: 0 });

const GAP = 6;
const EDGE = 8;
const FALLBACK_WIDTH = 176; // min-w-44

function toggle(): void {
    open.value = !open.value;
}
function close(): void {
    open.value = false;
}

// Menu di-teleport ke body dan diposisikan fixed, jadi tidak ikut terpotong
// oleh ancestor yang punya overflow-hidden/auto (mis. wrapper tabel).
function updatePosition(): void {
    const trigger = triggerRef.value?.getBoundingClientRect();
    if (!trigger) return;

    const width = menuRef.value?.offsetWidth || FALLBACK_WIDTH;
    const height = menuRef.value?.offsetHeight || 0;

    let left =
        props.align === 'start'
            ? trigger.left
            : props.align === 'center'
              ? trigger.left + trigger.width / 2 - width / 2
              : trigger.right - width;
    left = Math.min(Math.max(EDGE, left), window.innerWidth - width - EDGE);

    let top = trigger.bottom + GAP;
    if (height && top + height > window.innerHeight - EDGE) {
        const above = trigger.top - GAP - height;
        top = above >= EDGE ? above : Math.max(EDGE, window.innerHeight - EDGE - height);
    }

    position.value = { top, left };
}

watch(open, async (isOpen) => {
    if (!isOpen) return;
    await nextTick();
    updatePosition(); // sekali lagi setelah menu punya ukuran nyata
    await nextTick();
    updatePosition();
});

function onDoc(e: MouseEvent): void {
    const target = e.target as HTMLElement;
    if (triggerRef.value?.contains(target)) return;
    if (menuRef.value?.contains(target)) return;
    open.value = false;
}

function onKey(e: KeyboardEvent): void {
    if (e.key === 'Escape') open.value = false;
}

function onReflow(): void {
    if (open.value) updatePosition();
}

onMounted(() => {
    document.addEventListener('mousedown', onDoc);
    document.addEventListener('keydown', onKey);
    // capture: true supaya scroll di container dalam (tabel) ikut tertangkap
    window.addEventListener('scroll', onReflow, true);
    window.addEventListener('resize', onReflow);
});
onUnmounted(() => {
    document.removeEventListener('mousedown', onDoc);
    document.removeEventListener('keydown', onKey);
    window.removeEventListener('scroll', onReflow, true);
    window.removeEventListener('resize', onReflow);
});

provide('dropdownClose', close);
</script>

<template>
    <div class="relative inline-block">
        <span ref="triggerRef" @click="toggle">
            <slot name="trigger" :open="open" />
        </span>
        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-[var(--duration-fast)] ease-[var(--ease-out)]"
                enter-from-class="opacity-0 translate-y-1 scale-[0.97]"
                enter-to-class="opacity-100 translate-y-0 scale-100"
                leave-active-class="transition duration-[var(--duration-instant)] ease-[var(--ease-in-out)]"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="open"
                    ref="menuRef"
                    data-dropdown-menu="true"
                    role="menu"
                    :style="{ top: `${position.top}px`, left: `${position.left}px` }"
                    :class="
                        cn(
                            'fixed z-50 min-w-44 rounded-lg border border-[var(--border-subtle)] bg-[var(--surface-overlay)] text-[var(--text-default)] shadow-[var(--shadow-overlay)] p-1',
                            $props.class,
                        )
                    "
                >
                    <slot />
                </div>
            </Transition>
        </Teleport>
    </div>
</template>
