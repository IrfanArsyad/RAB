// @vitest-environment jsdom
import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import { defineComponent, h } from 'vue';
import DropdownMenu from './DropdownMenu.vue';

/**
 * Menu harus keluar dari ancestor ber-overflow (mis. wrapper tabel yang
 * overflow-hidden / overflow-x-auto), kalau tidak menunya terpotong.
 */
const Host = defineComponent({
    components: { DropdownMenu },
    template: `
        <div class="overflow-hidden" data-clipping-parent>
            <DropdownMenu>
                <template #trigger><button data-trigger>aksi</button></template>
                <button data-menu-item>Hapus baris</button>
            </DropdownMenu>
        </div>
    `,
});

describe('DropdownMenu', () => {
    it('tidak merender menu sebelum trigger diklik', () => {
        const wrapper = mount(Host, { attachTo: document.body });

        expect(document.querySelector('[data-dropdown-menu="true"]')).toBeNull();

        wrapper.unmount();
    });

    it('me-render menu di body, di luar ancestor ber-overflow', async () => {
        const wrapper = mount(Host, { attachTo: document.body });

        await wrapper.get('[data-trigger]').trigger('click');

        const menu = document.querySelector('[data-dropdown-menu="true"]');
        expect(menu).not.toBeNull();

        const clipper = document.querySelector('[data-clipping-parent]');
        expect(clipper?.contains(menu!)).toBe(false);
        expect(document.body.contains(menu!)).toBe(true);

        wrapper.unmount();
    });

    it('memposisikan menu secara fixed supaya tidak ikut ter-clip', async () => {
        const wrapper = mount(Host, { attachTo: document.body });

        await wrapper.get('[data-trigger]').trigger('click');

        const menu = document.querySelector('[data-dropdown-menu="true"]') as HTMLElement;
        expect(menu.className).toContain('fixed');
        expect(menu.style.top).not.toBe('');
        expect(menu.style.left).not.toBe('');

        wrapper.unmount();
    });

    it('menutup menu saat Escape ditekan', async () => {
        const wrapper = mount(Host, { attachTo: document.body });

        await wrapper.get('[data-trigger]').trigger('click');
        expect(document.querySelector('[data-dropdown-menu="true"]')).not.toBeNull();

        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }));
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(document.querySelector('[data-dropdown-menu="true"]')).toBeNull();

        wrapper.unmount();
    });
});
