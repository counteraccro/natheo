import { afterEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import VideoDialog from '@admin/Editors/NatheoEditor/Modules/Video/VideoDialog.vue';
import { ADMIN_CONTEXT, type AdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { mountView, translate } from '@tests/vue/Components/Admin/Editors/NatheoEditor/support';
import { labels } from '@tests/vue/Components/Admin/Ui/support';
import { UI_LABELS } from '@/vue/Composables/Admin/Ui/useUiLabels';
import { mediaOf, pickerContext } from '@tests/vue/Composables/Admin/Media/support';
import type { Editor } from '@tiptap/core';

/** happy-dom ne fournit pas showModal */
HTMLDialogElement.prototype.showModal ??= function (this: HTMLDialogElement) {
  this.open = true;
};
HTMLDialogElement.prototype.close ??= function (this: HTMLDialogElement) {
  this.open = false;
  this.dispatchEvent(new Event('close'));
};

const visit = mediaOf(10, {
  title: 'Visite',
  type: 'video',
  mimeType: 'video/mp4',
  extension: 'mp4',
  duration: 75,
  url: '/assets/medias/visite.mp4',
});

const openDialog = (editor: Editor, context: AdminContext | null) =>
  mount(VideoDialog, {
    props: { editor, command: 'video', t: translate, lang: 'fr' },
    attachTo: document.body,
    global: {
      provide: { [UI_LABELS as symbol]: labels, ...(context ? { [ADMIN_CONTEXT as symbol]: context } : {}) },
    },
  });

describe('VideoDialog', () => {
  let unmount: () => void = () => undefined;
  afterEach(() => unmount());

  it('insère une vidéo choisie dans la médiathèque, titre repris du média', async () => {
    const { wrapper, editor, emitted } = await mountView(null, { modelValue: 'Un texte' });
    const { context, mock } = pickerContext(true, [visit]);
    const dialog = openDialog(editor(), context);
    unmount = () => (dialog.unmount(), wrapper.unmount());
    await nextTick();
    await dialog
      .findAll('button')
      .find((button) => button.text() === 'video_dialog.pick')!
      .trigger('click');
    await vi.waitFor(() =>
      expect(mock.getCollection).toHaveBeenCalledWith('/admin/medias', expect.objectContaining({ type: 'video' }))
    );
    await flushPromises();
    await dialog.get('button[aria-pressed="false"]').trigger('click');
    await dialog
      .findAll('button')
      .find((button) => button.text() === 'media.picker.submit')!
      .trigger('click');
    await flushPromises();
    const [url, title] = dialog.findAll('form input');
    expect((url.element as HTMLInputElement).value).toBe('/assets/medias/visite.mp4');
    expect(url.attributes('readonly')).toBeDefined();
    expect((title.element as HTMLInputElement).value).toBe('Visite');
    expect(dialog.text()).toContain('1:15');
    expect(dialog.get('[data-source]').text()).toBe('video_dialog.source_file');
    await dialog.get('form').trigger('submit');
    expect(emitted[emitted.length - 1]).toContain('![Visite](/assets/medias/visite.mp4)');
  });

  it('montre la source reconnue et refuse une adresse inconnue ou un titre vide', async () => {
    const { wrapper, editor } = await mountView(null, { modelValue: 'Un texte' });
    const dialog = openDialog(editor(), null);
    unmount = () => (dialog.unmount(), wrapper.unmount());
    await nextTick();
    expect(dialog.text()).not.toContain('video_dialog.pick');
    const [url] = dialog.findAll('form input');
    await url.setValue('https://vimeo.com/1');
    await dialog.get('form').trigger('submit');
    expect(dialog.text()).toContain('video_dialog.url_invalid');
    expect(dialog.text()).toContain('video_dialog.title_required');
    await url.setValue('https://www.youtube.com/watch?v=dQw4w9WgXcQ');
    expect(dialog.get('[data-source]').text()).toBe('video_dialog.source_embed(YouTube,dQw4w9WgXcQ)');
    expect(editor().getMarkdown()).toBe('Un texte');
  });

  it('modifie la vidéo sélectionnée, crochets du titre échappés', async () => {
    const { wrapper, editor } = await mountView(null, { modelValue: 'Texte ![Démo \\*](https://dai.ly/x8abcd1)' });
    editor().commands.setNodeSelection(7);
    const dialog = openDialog(editor(), null);
    unmount = () => (dialog.unmount(), wrapper.unmount());
    await nextTick();
    expect(dialog.text()).toContain('video_dialog.title_edit');
    const [, title] = dialog.findAll('form input');
    expect((title.element as HTMLInputElement).value).toBe('Démo *');
    await dialog.get('form').trigger('submit');
    expect(editor().getMarkdown()).toBe('Texte ![Démo \\*](https://dai.ly/x8abcd1)');

    editor().commands.setNodeSelection(7);
    const again = openDialog(editor(), null);
    unmount = () => (again.unmount(), dialog.unmount(), wrapper.unmount());
    await nextTick();
    const [, newTitle] = again.findAll('form input');
    await newTitle.setValue('Démo [2]');
    await again.get('form').trigger('submit');
    expect(editor().getMarkdown()).toBe('Texte ![Démo \\[2\\]](https://dai.ly/x8abcd1)');
  });
});
