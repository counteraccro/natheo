import { describe, expect, it } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import MediaPickerDialog from '@admin/Modules/Media/Picker/MediaPickerDialog.vue';
import { ADMIN_CONTEXT, type AdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { UI_LABELS } from '@/vue/Composables/Admin/Ui/useUiLabels';
import { labels } from '@tests/vue/Components/Admin/Ui/support';
import { folderOf, mediaOf, pickerContext } from '@tests/vue/Composables/Admin/Media/support';

/** happy-dom ne fournit pas showModal */
HTMLDialogElement.prototype.showModal ??= function (this: HTMLDialogElement) {
  this.open = true;
};
HTMLDialogElement.prototype.close ??= function (this: HTMLDialogElement) {
  this.open = false;
  this.dispatchEvent(new Event('close'));
};

function mountPicker(context: AdminContext, type: 'img' | 'file' | 'video' = 'img') {
  return mount(MediaPickerDialog, {
    props: { open: true, type, locale: 'fr' },
    attachTo: document.body,
    global: { provide: { [UI_LABELS as symbol]: labels, [ADMIN_CONTEXT as symbol]: context } },
  });
}

describe('MediaPickerDialog', () => {
  it('ouvre un sous-dossier, remonte par le chemin et émet le média choisi', async () => {
    const { context, mock } = pickerContext(true);
    mock.getCollection.mockImplementation(async (path: string, query: Record<string, unknown> = {}) => ({
      members:
        path === '/admin/media_folders'
          ? query.parent === undefined
            ? [folderOf(1, { name: 'Photos' })]
            : []
          : query.folder === 1
            ? [mediaOf(10, { title: 'Plage' })]
            : [],
      total: 1,
      page: 1,
      lastPage: 1,
    }));
    const wrapper = mountPicker(context);
    await flushPromises();
    expect(wrapper.text()).toContain('media.picker.hint_img');
    await wrapper
      .findAll('button')
      .find((button) => button.text() === 'Photos')!
      .trigger('click');
    await flushPromises();
    expect(wrapper.get('nav[aria-label="media.picker.path_label"]').text()).toContain('Photos');
    await wrapper.get('button[aria-pressed="false"]').trigger('click');
    expect(wrapper.text()).toContain('media.picker.chosen');
    await wrapper
      .findAll('button')
      .find((button) => button.text() === 'media.picker.submit')!
      .trigger('click');
    expect(wrapper.emitted('choose')?.[0][0]).toMatchObject({ id: 10, title: 'Plage' });
    expect(wrapper.emitted('update:open')?.[0]).toEqual([false]);
    wrapper.unmount();
  });

  it('montre le dossier vide et cache l’envoi sans le droit d’ajouter', async () => {
    const { context } = pickerContext(true);
    const wrapper = mountPicker({ ...context, can: { ...context.can, canOperation: () => false } });
    await flushPromises();
    expect(wrapper.text()).toContain('media.picker.empty_img');
    expect(wrapper.text()).not.toContain('media.picker.upload_img');
    wrapper.unmount();
  });

  it('propose les vidéos : requête, textes et fichiers acceptés du type', async () => {
    const { context, mock } = pickerContext(true);
    mock.getCollection.mockResolvedValue({ members: [], total: 0, page: 1, lastPage: 1 });
    const wrapper = mountPicker(context, 'video');
    await flushPromises();
    expect(mock.getCollection).toHaveBeenCalledWith('/admin/medias', expect.objectContaining({ type: 'video' }));
    expect(wrapper.text()).toContain('media.picker.title_video');
    expect(wrapper.text()).toContain('media.picker.empty_video');
    expect(wrapper.text()).toContain('media.picker.hint_video');
    expect(wrapper.get('input[type="search"]').attributes('aria-label')).toBe('media.picker.search_video');
    expect(wrapper.find('input[type="file"]').attributes('accept')).toBe('video/*');
    wrapper.unmount();
  });

  it('annonce la durée d’une vidéo après son titre, pastille masquée aux lecteurs d’écran', async () => {
    const { context, mock } = pickerContext(true);
    mock.getCollection.mockImplementation(async (path: string) => ({
      members: path === '/admin/medias' ? [mediaOf(10, { title: 'Visite', type: 'video', duration: 75 })] : [],
      total: 1,
      page: 1,
      lastPage: 1,
    }));
    const wrapper = mountPicker(context, 'video');
    await flushPromises();
    const tile = wrapper.get('button[aria-pressed="false"]');
    const spoken = tile.findAll('span:not([aria-hidden="true"]):not(:has(*))').map((span) => span.text());
    expect(spoken).toEqual(['Visite', 'media.explorer.duration']);
    expect(tile.get('[aria-hidden="true"].tabular-nums').text()).toBe('1:15');
    wrapper.unmount();
  });

  it('choisit plusieurs images dans l’ordre, celles déjà prises restant inertes', async () => {
    const { context } = pickerContext(true, [mediaOf(1), mediaOf(2), mediaOf(3)]);
    const wrapper = mount(MediaPickerDialog, {
      props: { open: true, type: 'img', locale: 'fr', multiple: true, taken: [2], max: 10 },
      attachTo: document.body,
      global: { provide: { [UI_LABELS as symbol]: labels, [ADMIN_CONTEXT as symbol]: context } },
    });
    await flushPromises();
    const tiles = wrapper.findAll('button[aria-pressed]');
    expect(tiles[1].attributes('aria-disabled')).toBe('true');
    for (const index of [2, 1, 0]) await tiles[index].trigger('click');
    expect(tiles.map((tile) => tile.attributes('aria-pressed'))).toEqual(['true', 'false', 'true']);
    await wrapper
      .findAll('button')
      .find((button) => button.text() === 'media.picker.add')!
      .trigger('click');
    const [chosen] = wrapper.emitted('choose-many')![0] as [{ id: number }[]];
    expect(chosen.map((media) => media.id)).toEqual([3, 1]);
    expect(wrapper.emitted('choose')).toBeUndefined();
    wrapper.unmount();
  });
});
