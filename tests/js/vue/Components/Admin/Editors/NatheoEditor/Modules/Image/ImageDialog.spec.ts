import { afterEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import ImageDialog from '@admin/Editors/NatheoEditor/Modules/Image/ImageDialog.vue';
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

const beach = mediaOf(10, {
  title: 'Plage',
  alt: 'Sable fin',
  url: '/assets/medias/plage.png',
  width: 800,
  height: 600,
});

const adminContext = (visible: boolean) => pickerContext(visible, [beach]);

const openDialog = (editor: Editor, context: AdminContext | null, lang?: string) =>
  mount(ImageDialog, {
    props: { editor, command: 'image', t: translate, lang },
    attachTo: document.body,
    global: {
      provide: { [UI_LABELS as symbol]: labels, ...(context ? { [ADMIN_CONTEXT as symbol]: context } : {}) },
    },
  });

describe('ImageDialog', () => {
  let unmount: () => void = () => undefined;
  afterEach(() => unmount());

  it('insère une image choisie dans la médiathèque, texte alternatif dans la langue du texte', async () => {
    const { wrapper, editor, emitted } = await mountView(null, { modelValue: 'Un texte' });
    const { context, mock } = adminContext(true);
    const dialog = openDialog(editor(), context, 'en');
    unmount = () => (dialog.unmount(), wrapper.unmount());
    await nextTick();
    const pick = dialog.findAll('button').find((button) => button.text() === 'image_dialog.pick')!;
    await pick.trigger('click');
    // Sélecteur chargé à la demande
    await vi.waitFor(() =>
      expect(mock.getCollection).toHaveBeenCalledWith(
        '/admin/medias',
        expect.objectContaining({ type: 'img', locale: 'en' })
      )
    );
    await flushPromises();
    await dialog.get('button[aria-pressed="false"]').trigger('click');
    const choose = dialog.findAll('button').find((button) => button.text() === 'media.picker.submit')!;
    await choose.trigger('click');
    await flushPromises();
    const [url, alt] = dialog.findAll('form input');
    expect((url.element as HTMLInputElement).value).toBe('/assets/medias/plage.png');
    expect(url.attributes('readonly')).toBeDefined();
    expect((alt.element as HTMLInputElement).value).toBe('Sable fin');
    expect(dialog.text()).toContain('image_dialog.alt_help_media(anglais)');
    expect(dialog.text()).toContain('800 × 600');
    await dialog.get('form').trigger('submit');
    expect(emitted[emitted.length - 1]).toContain('![Sable fin](/assets/medias/plage.png)');
  });

  it('garde la saisie d’une adresse seule quand la médiathèque est masquée', async () => {
    const { wrapper, editor } = await mountView(null, { modelValue: 'Un texte' });
    const dialog = openDialog(editor(), adminContext(false).context);
    unmount = () => (dialog.unmount(), wrapper.unmount());
    await nextTick();
    expect(dialog.text()).not.toContain('image_dialog.pick');
    expect(dialog.findAll('form input')).toHaveLength(2);
  });

  it('garde la saisie d’une adresse seule hors du back-office', async () => {
    const { wrapper, editor } = await mountView(null, { modelValue: 'Un texte' });
    const dialog = openDialog(editor(), null);
    unmount = () => (dialog.unmount(), wrapper.unmount());
    await nextTick();
    expect(dialog.text()).not.toContain('image_dialog.pick');
  });

  it('modifie la taille et l’alignement de l’image sélectionnée', async () => {
    const { wrapper, editor } = await mountView(null, { modelValue: 'Texte ![Sable](/plage.png){.image-small}' });
    editor().commands.setNodeSelection(7);
    const dialog = openDialog(editor(), null);
    unmount = () => (dialog.unmount(), wrapper.unmount());
    await nextTick();
    const size = dialog.get('select[data-size]');
    expect((size.element as HTMLSelectElement).value).toBe('small');
    await size.setValue('large');
    await dialog.get('select[data-align]').setValue('right');
    await dialog.get('form').trigger('submit');
    expect(editor().getMarkdown()).toBe('Texte ![Sable](/plage.png){.image-large .image-right}');
  });

  it('remet la taille d’origine et le fil du texte', async () => {
    const { wrapper, editor } = await mountView(null, {
      modelValue: 'Texte ![Sable](/plage.png){.image-small .image-left}',
    });
    editor().commands.setNodeSelection(7);
    const dialog = openDialog(editor(), null);
    unmount = () => (dialog.unmount(), wrapper.unmount());
    await nextTick();
    await dialog.get('select[data-size]').setValue('');
    await dialog.get('select[data-align]').setValue('');
    await dialog.get('form').trigger('submit');
    expect(editor().getMarkdown()).toBe('Texte ![Sable](/plage.png)');
  });
});
