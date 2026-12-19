import { describe, expect, it } from 'vitest';
import { defineComponent, h, nextTick, ref, toRaw } from 'vue';
import { mount } from '@vue/test-utils';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { usePageTitle } from '@/vue/Composables/Admin/usePageTitle';
import { bootstrap } from '@tests/vue/Composables/Admin/support';

const title = ref('Tags');
const Screen = defineComponent({
  setup() {
    usePageTitle(() => ({ title: title.value, icon: 'tag' }));
    return () => h('main');
  },
});

describe('usePageTitle', () => {
  it("déclare l'écran, suit son titre et le retire au démontage", async () => {
    const context = createAdminContext(bootstrap());
    const wrapper = mount(Screen, { global: { provide: { [ADMIN_CONTEXT as symbol]: context } } });
    expect(context.page.value).toEqual({ title: 'Tags', icon: 'tag' });

    title.value = 'Nouveau tag';
    await nextTick();
    expect(context.page.value?.title).toBe('Nouveau tag');

    wrapper.unmount();
    expect(context.page.value).toBeNull();
  });

  it("garde l'écran suivant déjà déclaré", () => {
    const context = createAdminContext(bootstrap());
    const wrapper = mount(Screen, { global: { provide: { [ADMIN_CONTEXT as symbol]: context } } });
    const next = { title: 'Pages' };
    context.page.value = next;

    wrapper.unmount();
    expect(toRaw(context.page.value)).toBe(next);
  });
});
