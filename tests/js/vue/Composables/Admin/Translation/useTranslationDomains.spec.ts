import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, nextTick } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { notifyResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';
import {
  TRANSLATION_SETS,
  useTranslationDomains,
  type TranslationDomains,
} from '@/vue/Composables/Admin/Translation/useTranslationDomains';
import { bootstrap } from '@tests/vue/Composables/Admin/support';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminTranslationDomain } from '@/ts/Admin/Api/AdminTranslation.type';

const domainOf = (domain: string, untranslated = 0, overridden = 0, orphan = 0): AdminTranslationDomain => ({
  domain,
  locales: [
    { locale: 'fr', total: 10, untranslated: 0, overridden: 0, orphan: 0 },
    { locale: 'en', total: 10, untranslated, overridden, orphan },
  ],
});

async function setup() {
  const members = [domainOf('tag'), domainOf('page', 2), domainOf('menu', 0, 1), domainOf('media', 0, 0, 1)];
  const getCollection = vi.fn(() => Promise.resolve({ members, total: members.length, page: 1, lastPage: 1 }));
  const context = createAdminContext(bootstrap());
  Object.assign(context, { api: { getCollection } as unknown as ApiClient });
  let state!: TranslationDomains;
  const wrapper = mount(
    defineComponent({
      setup() {
        state = useTranslationDomains();
        return () => h('div');
      },
    }),
    { global: { provide: { [ADMIN_CONTEXT as symbol]: context } } }
  );
  await flushPromises();
  return { state, getCollection, wrapper };
}

afterEach(() => vi.restoreAllMocks());

describe('useTranslationDomains', () => {
  it('compte les domaines de chaque filtre, orphelines comprises dans les modifiés', async () => {
    const { state } = await setup();
    expect(state.loading.value).toBe(false);
    expect(state.counts.value).toEqual({ all: 4, untranslated: 1, overridden: 2 });
  });

  it('filtre par état et par nom', async () => {
    const { state } = await setup();
    state.filter.value = 'overridden';
    expect(state.visible.value.map((domain) => domain.domain)).toEqual(['menu', 'media']);
    state.search.value = ' ME ';
    state.filter.value = 'all';
    expect(state.visible.value.map((domain) => domain.domain)).toEqual(['menu', 'media']);
  });

  it('relit les domaines après un enregistrement de traductions, plus après le démontage', async () => {
    const { getCollection, wrapper } = await setup();
    notifyResourceChange(TRANSLATION_SETS, { ids: ['tag/en'] });
    await flushPromises();
    expect(getCollection).toHaveBeenCalledTimes(2);
    wrapper.unmount();
    await nextTick();
    notifyResourceChange(TRANSLATION_SETS, { ids: ['tag/en'] });
    expect(getCollection).toHaveBeenCalledTimes(2);
  });
});
