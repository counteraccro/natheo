import { afterEach, describe, expect, it, vi } from 'vitest';
import { nextTick } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import LinkDialog from '@admin/Editors/NatheoEditor/Modules/Link/LinkDialog.vue';
import { mountView, translate } from '@tests/vue/Components/Admin/Editors/NatheoEditor/support';
import { labels, withLabels } from '@tests/vue/Components/Admin/Ui/support';
import { mediaOf, pickerContext } from '@tests/vue/Composables/Admin/Media/support';
import { ADMIN_CONTEXT } from '@/vue/Composables/Admin/useAdminContext';
import { UI_LABELS } from '@/vue/Composables/Admin/Ui/useUiLabels';
import type { Editor } from '@tiptap/core';
import type { AdminContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdminPage } from '@/ts/Admin/Api/AdminPage.type';

/** happy-dom ne fournit pas showModal */
HTMLDialogElement.prototype.showModal ??= function (this: HTMLDialogElement) {
  this.open = true;
};
HTMLDialogElement.prototype.close ??= function (this: HTMLDialogElement) {
  this.open = false;
  this.dispatchEvent(new Event('close'));
};

const openDialog = (editor: Editor) =>
  mount(LinkDialog, withLabels({ props: { editor, command: 'link', t: translate }, attachTo: document.body }));

describe('LinkDialog', () => {
  let unmount: () => void = () => undefined;
  afterEach(() => unmount());

  it('pose un lien sur la sélection', async () => {
    const { wrapper, editor, emitted } = await mountView(null, { modelValue: 'Un texte' });
    editor().commands.setTextSelection({ from: 4, to: 9 });
    const dialog = openDialog(editor());
    unmount = () => (dialog.unmount(), wrapper.unmount());
    await nextTick();
    const [url, text] = dialog.findAll('input');
    expect((text.element as HTMLInputElement).value).toBe('texte');
    await url.setValue('https://natheo.fr');
    await dialog.get('form').trigger('submit');
    expect(emitted[emitted.length - 1]).toBe('Un [texte](https://natheo.fr)');
    expect(dialog.emitted('close')).toBeTruthy();
  });

  it('refuse une adresse non autorisée', async () => {
    const { wrapper, editor, emitted } = await mountView(null, { modelValue: 'Un texte' });
    const dialog = openDialog(editor());
    unmount = () => (dialog.unmount(), wrapper.unmount());
    await nextTick();
    await dialog.findAll('input')[0].setValue('javascript:alert(1)');
    await dialog.get('form').trigger('submit');
    expect(dialog.text()).toContain('link_dialog.error');
    expect(emitted).toEqual([]);
  });

  it('modifie puis retire un lien existant', async () => {
    const { wrapper, editor, emitted } = await mountView(null, { modelValue: 'Voir [la page](P#12)' });
    editor().commands.setTextSelection(8);
    const dialog = openDialog(editor());
    unmount = () => (dialog.unmount(), wrapper.unmount());
    await nextTick();
    expect((dialog.findAll('input')[0].element as HTMLInputElement).value).toBe('P#12');
    expect(dialog.text()).toContain('link_dialog.title_edit');
    const remove = dialog.findAll('button').find((button) => button.text() === 'link_dialog.remove');
    await remove?.trigger('click');
    expect(emitted[emitted.length - 1]).toBe('Voir la page');
  });

  it('lie un document de la médiathèque, son titre servant de texte', async () => {
    const { wrapper, editor, emitted } = await mountView(null, { modelValue: 'Un texte' });
    const doc = mediaOf(11, { title: 'Tarifs', type: 'file', extension: 'pdf', url: '/assets/medias/tarifs.pdf' });
    const { context, mock } = pickerContext(true, [doc]);
    editor().commands.setTextSelection(9);
    const dialog = mount(LinkDialog, {
      props: { editor: editor(), command: 'link', t: translate, lang: 'fr' },
      attachTo: document.body,
      global: { provide: { [UI_LABELS as symbol]: labels, [ADMIN_CONTEXT as symbol]: context } },
    });
    unmount = () => (dialog.unmount(), wrapper.unmount());
    await nextTick();
    await dialog.get('[role="radio"][aria-checked="false"]').trigger('click');
    await dialog
      .findAll('button')
      .find((button) => button.text() === 'link_dialog.pick')!
      .trigger('click');
    await vi.waitFor(() =>
      expect(mock.getCollection).toHaveBeenCalledWith('/admin/medias', expect.objectContaining({ type: 'file' }))
    );
    await flushPromises();
    await dialog.get('button[aria-pressed="false"]').trigger('dblclick');
    await flushPromises();
    const [url, text] = dialog.findAll('form input');
    expect((url.element as HTMLInputElement).value).toBe('/assets/medias/tarifs.pdf');
    expect((text.element as HTMLInputElement).value).toBe('Tarifs');
    await dialog.get('form').trigger('submit');
    expect(emitted[emitted.length - 1]).toBe('Un texte[Tarifs](/assets/medias/tarifs.pdf)');
  });

  it('lie une page du site choisie par sa recherche, son titre servant de texte', async () => {
    const { wrapper, editor, emitted } = await mountView(null, { modelValue: 'Un texte' });
    const { context, mock } = pickerContext(true, [pageOf(5, 'Tarifs', 'draft')] as never[]);
    editor().commands.setTextSelection(9);
    const dialog = mountWithContext(editor(), context);
    unmount = () => (dialog.unmount(), wrapper.unmount());
    await nextTick();
    expect(dialog.get('[role="radio"][aria-checked="true"]').text()).toBe('link_dialog.mode_page');

    await dialog.get('form').trigger('submit');
    expect(dialog.text()).toContain('link_dialog.page_required');
    expect(emitted).toEqual([]);

    const input = dialog.get('input[role="combobox"]');
    await input.setValue('tar');
    await vi.waitFor(() => expect(dialog.findAll('[role="option"]')).toHaveLength(1), { timeout: 2000 });
    expect(mock.getCollection).toHaveBeenCalledWith(
      '/admin/pages',
      { search: 'tar', itemsPerPage: 8 },
      expect.anything()
    );
    expect(dialog.get('[role="option"]').text()).toContain('/fr/page/tarifs');
    expect(dialog.get('[role="option"]').text()).toContain('link_dialog.status_draft');
    await input.trigger('keydown', { key: 'Enter' });
    await flushPromises();
    expect(dialog.text()).toContain('Tarifs');
    const inputs = dialog.findAll('form input');
    expect((inputs[inputs.length - 1].element as HTMLInputElement).value).toBe('Tarifs');

    await dialog.get('form').trigger('submit');
    expect(emitted[emitted.length - 1]).toBe('Un texte[Tarifs](P#5)');
  });

  it('ouvre un lien vers une page sur cette page, titre lu, et permet d’en changer', async () => {
    const { wrapper, editor } = await mountView(null, { modelValue: 'Voir [la page](P#12)' });
    const { context, mock } = pickerContext(true, []);
    mock.get.mockImplementation(async () => pageOf(12, 'Accueil', 'publish'));
    editor().commands.setTextSelection(8);
    const dialog = mountWithContext(editor(), context);
    unmount = () => (dialog.unmount(), wrapper.unmount());
    await flushPromises();
    expect(mock.get).toHaveBeenCalledWith('/admin/pages/12');
    expect(dialog.text()).toContain('Accueil');
    expect(dialog.text()).toContain('link_dialog.status_publish');

    await dialog
      .findAll('button')
      .find((button) => button.text() === 'link_dialog.page_change')!
      .trigger('click');
    expect(dialog.find('input[role="combobox"]').exists()).toBe(true);
  });

  it('reste sur l’adresse sans accès au module Pages', async () => {
    const { wrapper, editor } = await mountView(null, { modelValue: 'Un texte' });
    const { context } = pickerContext(false, []);
    const dialog = mountWithContext(editor(), context);
    unmount = () => (dialog.unmount(), wrapper.unmount());
    await nextTick();
    expect(dialog.find('[role="radiogroup"]').exists()).toBe(false);
    expect(dialog.text()).toContain('link_dialog.url');
  });
});

/**
 * Dialogue monté dans le contexte du back-office
 * @param editor
 * @param context
 */
function mountWithContext(editor: Editor, context: AdminContext) {
  return mount(LinkDialog, {
    props: { editor, command: 'link', t: translate, lang: 'fr' },
    attachTo: document.body,
    global: { provide: { [UI_LABELS as symbol]: labels, [ADMIN_CONTEXT as symbol]: context } },
  });
}

/**
 * Page de la collection du module Pages
 * @param id
 * @param title
 * @param status
 */
function pageOf(id: number, title: string, status: AdminPage['status']): AdminPage {
  return {
    id,
    title,
    status,
    disabled: false,
    validationStatus: 'none',
    category: 'page',
    translations: [{ locale: 'fr', title, slug: title.toLowerCase() }],
    menus: [],
    landingPage: false,
    hasDraft: false,
    tags: [],
    author: null,
    readCount: 0,
    commentCount: 0,
    validation: null,
    createdAt: null,
    updatedAt: null,
    permissions: { edit: true, disable: true, delete: true },
    menuLock: null,
  };
}
