import { describe, expect, it, vi } from 'vitest';
import { reactive } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import PageCarouselBlockEditor from '@admin/Modules/Page/Blocks/PageCarouselBlockEditor.vue';
import PageCarouselBlockSummary from '@admin/Modules/Page/Blocks/PageCarouselBlockSummary.vue';
import { pageBlockType } from '@admin/Modules/Page/pageBlockTypes';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { UI_LABELS } from '@/vue/Composables/Admin/Ui/useUiLabels';
import { bootstrap } from '@tests/vue/Composables/Admin/support';
import { labels } from '@tests/vue/Components/Admin/Ui/support';
import type { AdminCarouselSummary } from '@/ts/Admin/Api/AdminCarousel.type';
import type { AdminPageBlock } from '@/ts/Admin/Api/AdminPage.type';

const t = (key: string, params: Record<string, unknown> = {}): string =>
  Object.keys(params).length ? `${key} ${JSON.stringify(params)}` : key;

const carouselOf = (values: Partial<AdminCarouselSummary> = {}): AdminCarouselSummary => ({
  id: 3,
  title: 'Vues',
  disabled: false,
  format: 'thumbnails',
  imageCount: 5,
  visibleImageCount: 5,
  ...values,
});

const blockOf = (carousel: AdminCarouselSummary | null): AdminPageBlock =>
  reactive({ id: 1, slot: 1, type: 'carousel', content: { carousel } });

function globalWith(getCollection = vi.fn(), allowed = true) {
  const context = createAdminContext(bootstrap());
  const loadDomain = vi.fn().mockResolvedValue(undefined);
  const value = {
    ...context,
    t,
    api: { getCollection },
    translator: { ...context.translator, loadDomain },
    can: { ...context.can, canOperation: () => allowed },
  };
  return {
    loadDomain,
    global: { provide: { [ADMIN_CONTEXT as symbol]: value, [UI_LABELS as symbol]: labels } },
  };
}

const editor = (block: AdminPageBlock, options = globalWith(), readonly = false) =>
  mount(PageCarouselBlockEditor, { props: { block, index: 0, readonly }, global: options.global });

describe('PageCarouselBlockEditor', () => {
  it('garde le résumé du carrousel choisi dans la recherche', async () => {
    const getCollection = vi.fn().mockResolvedValue({
      members: [{ ...carouselOf({ id: 8, title: 'Accueil', format: 'multiple' }), author: null, permissions: {} }],
    });
    const block = blockOf(null);
    const wrapper = editor(block, globalWith(getCollection));
    expect(wrapper.text()).toContain('page.block.carousel_none');

    vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] });
    await wrapper.find('[role="combobox"]').setValue('acc');
    await vi.runAllTimersAsync();
    vi.useRealTimers();
    await flushPromises();
    expect(getCollection.mock.calls[0].slice(0, 2)).toEqual(['/admin/carousels', { search: 'acc', itemsPerPage: 8 }]);
    await wrapper.find('[role="option"]').trigger('click');
    expect(block.content).toEqual({ carousel: carouselOf({ id: 8, title: 'Accueil', format: 'multiple' }) });
    expect(wrapper.text()).toContain('carousel.format.multiple, carousel.choice.images {"count":5}');
  });

  it('prévient quand le bloc n’apparaîtra pas sur le site', () => {
    expect(editor(blockOf(carouselOf())).text()).not.toContain('_help');
    expect(editor(blockOf(carouselOf({ disabled: true }))).text()).toContain('carousel.choice.disabled_help');
    expect(editor(blockOf(carouselOf({ visibleImageCount: 0 }))).text()).toContain('carousel.choice.empty_help');
  });

  it('reste en lecture sans droit sur les carrousels ou sur la page', () => {
    const forbidden = editor(blockOf(carouselOf()), globalWith(vi.fn(), false));
    expect(forbidden.find('[role="combobox"]').exists()).toBe(false);
    expect(forbidden.text()).toContain('page.block.carousel_unavailable');
    const readonly = editor(blockOf(carouselOf()), globalWith(), true);
    expect(readonly.find('[role="combobox"]').exists()).toBe(false);
    expect(readonly.text()).not.toContain('page.block.carousel_unavailable');
  });
});

describe('PageCarouselBlockSummary', () => {
  it('montre le titre, le format et l’état, et charge les textes des formats', () => {
    const options = globalWith();
    const summary = (carousel: AdminCarouselSummary | null) =>
      mount(PageCarouselBlockSummary, { props: { block: blockOf(carousel) }, global: options.global }).text();
    expect(summary(carouselOf({ disabled: true }))).toMatch(/Vues.*carousel\.format\.thumbnails.*choice\.disabled/s);
    expect(summary(null)).toBe('page.block.carousel_none');
    expect(options.loadDomain).toHaveBeenCalledWith('carousel');
  });
});

describe('pageBlockType', () => {
  it('masque le type sans accès aux carrousels', () => {
    expect(pageBlockType('carousel').operation).toBe('admin_carousel_get_collection');
  });
});
