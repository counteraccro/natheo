import { afterEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import CarouselDialog from '@admin/Editors/NatheoEditor/Modules/Carousel/CarouselDialog.vue';
import CarouselReferenceSummary from '@admin/Editors/NatheoEditor/Modules/Carousel/CarouselReferenceSummary.vue';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { UI_LABELS } from '@/vue/Composables/Admin/Ui/useUiLabels';
import { mountView, translate } from '@tests/vue/Components/Admin/Editors/NatheoEditor/support';
import { labels } from '@tests/vue/Components/Admin/Ui/support';
import { bootstrap } from '@tests/vue/Composables/Admin/support';

/** happy-dom ne fournit pas showModal */
HTMLDialogElement.prototype.showModal ??= function (this: HTMLDialogElement) {
  this.open = true;
};
HTMLDialogElement.prototype.close ??= function (this: HTMLDialogElement) {
  this.open = false;
  this.dispatchEvent(new Event('close'));
};

const carouselOf = (id: number, title: string, values = {}) => ({
  id,
  title,
  disabled: false,
  format: 'multiple',
  imageCount: 5,
  visibleImageCount: 5,
  ...values,
});

function provideWith(get = vi.fn(), getCollection = vi.fn(), allowed = true) {
  const context = createAdminContext(bootstrap());
  const value = {
    ...context,
    t: translate,
    api: { get, getCollection },
    translator: { ...context.translator, loadDomain: vi.fn().mockResolvedValue(undefined) },
    can: { ...context.can, canOperation: () => allowed },
  };
  return { provide: { [ADMIN_CONTEXT as symbol]: value, [UI_LABELS as symbol]: labels } };
}

let unmount: () => void = () => undefined;
afterEach(() => {
  unmount();
  vi.useRealTimers();
});

describe('CarouselDialog', () => {
  it('insère le carrousel choisi dans la recherche, sans le relire', async () => {
    const { wrapper, editor } = await mountView(null, { modelValue: '' });
    const get = vi.fn();
    const getCollection = vi.fn().mockResolvedValue({ members: [carouselOf(41, 'Accueil')] });
    const dialog = mount(CarouselDialog, {
      props: { editor: editor(), command: 'carousel', t: translate, lang: 'fr' },
      attachTo: document.body,
      global: provideWith(get, getCollection),
    });
    unmount = () => (dialog.unmount(), wrapper.unmount());
    const submit = () => dialog.findAll('button').find((button) => button.text() === 'carousel_dialog.submit_new')!;
    expect(submit().attributes('disabled')).toBeDefined();

    vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] });
    await dialog.find('[role="combobox"]').setValue('acc');
    await vi.runAllTimersAsync();
    vi.useRealTimers();
    await flushPromises();
    await dialog.find('[role="option"]').trigger('click');
    expect(dialog.text()).toContain('Accueil');
    expect(get).not.toHaveBeenCalled();
    await submit().trigger('click');
    expect(editor().getMarkdown()).toContain('[[carousel:41]]');
  });

  it('part du carrousel sélectionné et attend un autre choix', async () => {
    const { wrapper, editor } = await mountView(null, { modelValue: '[[carousel:42]]' });
    editor().commands.setNodeSelection(0);
    const dialog = mount(CarouselDialog, {
      props: { editor: editor(), command: 'carouselEdit', t: translate, lang: 'fr' },
      attachTo: document.body,
      global: provideWith(vi.fn().mockResolvedValue(carouselOf(42, 'Vues'))),
    });
    unmount = () => (dialog.unmount(), wrapper.unmount());
    await flushPromises();
    expect(dialog.text()).toContain('carousel_dialog.title_edit');
    expect(dialog.text()).toContain('Vues');
    const submit = dialog.findAll('button').find((button) => button.text() === 'carousel_dialog.submit_edit')!;
    expect(submit.attributes('disabled')).toBeDefined();
  });
});

describe('CarouselReferenceSummary', () => {
  const summary = async (id: number, get = vi.fn(), allowed = true) => {
    const wrapper = mount(CarouselReferenceSummary, { props: { id }, global: provideWith(get, vi.fn(), allowed) });
    unmount = () => wrapper.unmount();
    await flushPromises();
    return wrapper.text();
  };

  it('montre le carrousel lu une seule fois et prévient s’il est absent du site', async () => {
    const get = vi.fn().mockResolvedValue(carouselOf(43, 'Vues', { disabled: true }));
    expect(await summary(43, get)).toContain('Vues');
    expect(await summary(43, get)).toContain('carousel.choice.disabled_help');
    expect(get).toHaveBeenCalledTimes(1);
  });

  it('distingue un carrousel supprimé d’un carrousel illisible', async () => {
    expect(await summary(44, vi.fn().mockRejectedValue(new ApiError(404, 'Absent')))).toContain('carousel.missing');
    expect(await summary(45, vi.fn().mockRejectedValue(new ApiError(500, 'Panne')))).toBe('carousel.unknown(45)');
  });

  it('montre le numéro sans interroger l’API quand l’accès manque', async () => {
    const get = vi.fn();
    expect(await summary(46, get, false)).toBe('carousel.unknown(46)');
    expect(get).not.toHaveBeenCalled();
  });
});
