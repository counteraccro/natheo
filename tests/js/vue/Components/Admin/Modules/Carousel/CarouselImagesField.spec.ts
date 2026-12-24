import { beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, nextTick, reactive, ref } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import CarouselImagesField from '@admin/Modules/Carousel/CarouselImagesField.vue';
import { ADMIN_CONTEXT } from '@/vue/Composables/Admin/useAdminContext';
import { UI_LABELS } from '@/vue/Composables/Admin/Ui/useUiLabels';
import { carouselImage } from '@/vue/Composables/Admin/Carousel/carouselImages';
import { notificationState } from '@/vue/Composables/Global/toast';
import { labels } from '@tests/vue/Components/Admin/Ui/support';
import { folderOf, mediaOf, pickerContext } from '@tests/vue/Composables/Admin/Media/support';
import type { FormScreenState } from '@/ts/Admin/Screen/FormScreen.type';
import type { AdminCarousel, AdminCarouselImage } from '@/ts/Admin/Api/AdminCarousel.type';

const PickerStub = vi.hoisted(() => ({ name: 'PickerStub' }));
vi.mock('@admin/Modules/Media/Picker/MediaPickerDialog.vue', () => ({
  __esModule: true,
  default: defineComponent({
    ...PickerStub,
    props: { multiple: Boolean, taken: { type: Array }, max: { type: Number } },
    emits: ['choose-many'],
    render: () => null,
  }),
}));

const LOCALES = ['fr', 'en', 'es'];
const imagesOf = (...ids: number[]): AdminCarouselImage[] => ids.map((id) => carouselImage(mediaOf(id), LOCALES));

function mountField(images: AdminCarouselImage[], options: { canEdit?: boolean; library?: boolean } = {}) {
  const { context, mock } = pickerContext(options.library ?? true);
  const data = reactive<Partial<AdminCarousel>>({ images });
  const screen = {
    canEdit: ref(options.canEdit ?? true),
    activeLocale: ref('fr'),
    locales: LOCALES,
    iri: (collection: string, id: number) => `/api/v2${collection}/${id}`,
  } as unknown as FormScreenState<AdminCarousel>;
  const wrapper = mount(CarouselImagesField, {
    attachTo: document.body,
    props: {
      data,
      screen,
      images: data.images,
      'onUpdate:images': async (value: AdminCarouselImage[]) => {
        data.images = value;
        await wrapper.setProps({ images: value });
      },
    },
    global: {
      provide: { [ADMIN_CONTEXT as symbol]: context, [UI_LABELS as symbol]: labels },
    },
  });
  const ids = () => data.images!.map((image) => image.media.id);
  const action = (index: number, name: string) =>
    wrapper.findAll('[data-carousel-image]')[index].find(`[data-action="${name}"]`);
  return { wrapper, data, screen, ids, action, mock };
}

describe('CarouselImagesField', () => {
  beforeEach(() => {
    document.body.innerHTML = '';
    notificationState.items = [];
  });

  it('déplace une image au bouton et garde le focus sur la ligne', async () => {
    const { ids, action } = mountField(imagesOf(1, 2, 3));
    expect(action(0, 'up').attributes('disabled')).toBeDefined();
    await action(1, 'up').trigger('click');
    await flushPromises();
    expect(ids()).toEqual([2, 1, 3]);
    // « Monter » n'est plus possible en tête : le focus passe au bouton suivant de la même ligne
    expect(document.activeElement).toBe(action(0, 'down').element);
    await action(0, 'down').trigger('click');
    await flushPromises();
    expect(ids()).toEqual([1, 2, 3]);
    expect(document.activeElement).toBe(action(1, 'down').element);
  });

  it('retire les images, puis propose d’en ajouter', async () => {
    const { wrapper, ids, action } = mountField(imagesOf(1, 2));
    await action(1, 'remove').trigger('click');
    await flushPromises();
    expect(ids()).toEqual([1]);
    expect(document.activeElement).toBe(action(0, 'remove').element);
    await action(0, 'remove').trigger('click');
    await flushPromises();
    expect(ids()).toEqual([]);
    expect(wrapper.text()).toContain('carousel.images.empty_title');
    expect(document.activeElement).toBe(wrapper.find('[data-carousel-pick]').element);
  });

  it('écrit la légende de la langue ouverte', async () => {
    const { wrapper, data, screen } = mountField(imagesOf(1));
    await wrapper.find('[data-carousel-image] input').setValue('Plage');
    screen.activeLocale.value = 'en';
    await nextTick();
    await wrapper.find('[data-carousel-image] input').setValue('Beach');
    expect(data.images![0].translations.map((translation) => translation.caption)).toEqual(['Plage', 'Beach', '']);
    expect(wrapper.findAll('[role="tab"]').map((tab) => tab.text().slice(-3))).toEqual(['1/1', '1/1', '0/1']);
  });

  it('ajoute les images choisies à la suite, sans repasser celles du carrousel', async () => {
    const { wrapper, ids } = mountField(imagesOf(1));
    await flushPromises();
    const picker = wrapper.findComponent(PickerStub);
    expect(picker.props()).toMatchObject({ multiple: true, taken: [1], max: 49 });
    picker.vm.$emit('choose-many', [mediaOf(5), mediaOf(4)]);
    await flushPromises();
    expect(ids()).toEqual([1, 5, 4]);
  });

  it('garde l’ordre des fichiers envoyés et n’ajoute pas deux fois une image', async () => {
    const { wrapper, ids, mock } = mountField(imagesOf(1));
    mock.getCollection.mockResolvedValue({
      members: [folderOf(4, { name: 'Carrousels' })],
      total: 1,
      page: 1,
      lastPage: 1,
    });
    const pending: ((id: number) => void)[] = [];
    mock.upload.mockImplementation(() => new Promise((resolve) => pending.push((id) => resolve(mediaOf(id)))));
    const input = wrapper.find('input[type="file"]');
    const files = ['a.png', 'b.png', 'c.png'].map((name) => new File(['x'], name, { type: 'image/png' }));
    Object.defineProperty(input.element, 'files', { value: files });
    await input.trigger('change');
    await flushPromises();
    pending[1](11);
    await flushPromises();
    pending[0](10);
    await flushPromises();
    expect(ids()).toEqual([1, 10, 11]);
    pending[2](1);
    await flushPromises();
    expect(ids()).toEqual([1, 10, 11]);
    expect(notificationState.items.map((item) => item.type)).toEqual(['info']);
  });

  it('compte les fichiers en attente du dossier et prévient pour une image sans place', async () => {
    const { wrapper, data, ids, mock } = mountField(imagesOf(...Array.from({ length: 48 }, (_, i) => i + 1)));
    let openFolder = (): void => undefined;
    mock.getCollection.mockImplementation(
      () =>
        new Promise((resolve) => {
          openFolder = () =>
            resolve({ members: [folderOf(4, { name: 'Carrousels' })], total: 1, page: 1, lastPage: 1 });
        })
    );
    let next = 100;
    mock.upload.mockImplementation(async () => mediaOf(next++));
    const input = wrapper.find('input[type="file"]');
    const drop = async (...names: string[]) => {
      const value = names.map((name) => new File(['x'], name, { type: 'image/png' }));
      Object.defineProperty(input.element, 'files', { value, configurable: true });
      await input.trigger('change');
    };
    await drop('a.png');
    await drop('b.png', 'c.png');
    expect(notificationState.items.map((item) => item.title)).toEqual([
      expect.stringContaining('carousel.images.max_reached'),
    ]);
    data.images = [...data.images!, ...imagesOf(90)];
    openFolder();
    await flushPromises();
    expect(mock.upload).toHaveBeenCalledTimes(2);
    expect(ids()).toHaveLength(50);
    expect(notificationState.items[0].title).toContain('carousel.images.not_added');
  });

  it('écarte les fichiers qui ne sont pas des images avant de compter les places', async () => {
    const { wrapper, ids, mock } = mountField(imagesOf(...Array.from({ length: 49 }, (_, i) => i + 1)));
    mock.getCollection.mockResolvedValue({
      members: [folderOf(4, { name: 'Carrousels' })],
      total: 1,
      page: 1,
      lastPage: 1,
    });
    mock.upload.mockResolvedValue(mediaOf(100));
    const input = wrapper.find('input[type="file"]');
    const value = [
      new File(['x'], 'a.pdf', { type: 'application/pdf' }),
      new File(['x'], 'b.png', { type: 'image/png' }),
    ];
    Object.defineProperty(input.element, 'files', { value });
    await input.trigger('change');
    await flushPromises();
    expect(ids()[49]).toBe(100);
    expect(notificationState.items.map((item) => item.title)).toEqual([
      expect.stringContaining('carousel.images.not_images'),
    ]);
  });

  it('ignore une image choisie que le carrousel contient déjà, et celles qui dépassent la limite', async () => {
    const { wrapper, ids } = mountField(imagesOf(...Array.from({ length: 49 }, (_, i) => i + 1)));
    await flushPromises();
    const picker = wrapper.findComponent(PickerStub);
    picker.vm.$emit('choose-many', [mediaOf(1)]);
    await flushPromises();
    expect(ids()).toHaveLength(49);
    picker.vm.$emit('choose-many', [mediaOf(1), mediaOf(60), mediaOf(61)]);
    await flushPromises();
    expect(ids().slice(-2)).toEqual([49, 60]);
    expect(notificationState.items.map((item) => item.title)).toEqual([
      expect.stringContaining('carousel.images.not_added'),
    ]);
  });

  it('signale une image à la corbeille et une image sans texte alternatif', () => {
    const [trashed, bare, described] = imagesOf(1, 2, 3);
    trashed.media.trashed = true;
    described.media.alt = 'Une plage';
    const rows = mountField([trashed, bare, described]).wrapper.findAll('[data-carousel-image]');
    expect(rows[0].text()).toContain('carousel.images.trashed');
    expect(rows[1].text()).toContain('carousel.images.no_alt');
    expect(rows[2].text()).not.toMatch(/no_alt|trashed/);
  });

  it('masque l’ajout sans médiathèque et toute action en lecture seule', () => {
    const closed = mountField(imagesOf(1), { library: false });
    expect(closed.wrapper.text()).toContain('carousel.images.media_disabled');
    expect(closed.wrapper.find('[data-carousel-pick]').exists()).toBe(false);
    expect(closed.action(0, 'remove').exists()).toBe(true);
    const { wrapper } = mountField(imagesOf(1), { canEdit: false });
    expect(wrapper.find('[data-carousel-image] input, [data-carousel-handle], [data-action]').exists()).toBe(false);
    expect(wrapper.text()).toContain('carousel.images.no_caption');
  });
});
