import { flushPromises, mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import SetupGuideBlock from '@/vue/Components/Admin/Modules/Dashboard/SetupGuideBlock.vue';
import { ADMIN_CONTEXT, type AdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { UI_LABELS } from '@/vue/Composables/Admin/Ui/useUiLabels';
import type { DashboardBlockProps } from '@ui';
import { labels } from '@tests/vue/Components/Admin/Ui/support';

/**
 * Bloc monté avec une adresse du site non réglée
 * @param editable
 */
const mountGuide = async (editable: boolean) => {
  const context = {
    api: {
      get: vi.fn().mockResolvedValue({
        dismissed: false,
        complete: false,
        checks: [{ id: 'site_address', ok: false, tokens: [], editable }],
      }),
    },
    t: (key: string) => key,
    menu: { hrefOf: () => '/options' },
  } as unknown as AdminContext;
  const wrapper = mount(SetupGuideBlock, {
    props: { block: { id: 'setup_guide' } } as unknown as DashboardBlockProps,
    global: {
      provide: { [ADMIN_CONTEXT as symbol]: context, [UI_LABELS as symbol]: labels },
      stubs: { DashboardBlockFrame: { template: '<div><slot name="aside" /><slot /></div>' } },
    },
  });
  await flushPromises();
  return wrapper;
};

describe('SetupGuideBlock', () => {
  it('mène aux options quand l’utilisateur peut faire le réglage', async () => {
    const wrapper = await mountGuide(true);
    expect(wrapper.get('li').text()).toContain('dashboard.setup_guide.site_address_todo');
    expect(wrapper.get('li').text()).not.toContain('super_admin');
    expect(wrapper.find('li a').exists()).toBe(true);
  });

  it('renvoie vers un super administrateur sinon, sans lien', async () => {
    const wrapper = await mountGuide(false);
    expect(wrapper.get('li').text()).toBe('dashboard.setup_guide.site_address_todo_super_admin');
    expect(wrapper.find('li a').exists()).toBe(false);
  });
});
