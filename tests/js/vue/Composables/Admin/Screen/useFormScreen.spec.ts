import { afterEach, describe, expect, it, vi } from 'vitest';
import { createAdminResource } from '@/vue/Composables/Admin/useAdminResource';
import { createFormScreen } from '@/vue/Composables/Admin/Screen/useFormScreen';
import { defineFormScreen } from '@/vue/Composables/Admin/Screen/defineScreen';
import { leaveGuard } from '@/vue/Composables/Admin/leaveGuard';
import { onResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminCan } from '@/vue/Composables/Admin/useCan';
import type { TranslationsField } from '@/ts/Admin/Screen/FormScreen.type';

type Tag = {
  id: number;
  color: string;
  disabled: boolean;
  translations: { locale: string; label: string }[];
  permissions?: { edit: boolean; disable: boolean; delete: boolean };
};

const labelField: TranslationsField = {
  type: 'translations',
  name: 'translations',
  field: 'label',
  label: 'tag.form.label',
  copyFromCurrent: true,
};

const descriptor = defineFormScreen<Tag>({
  resource: '/admin/tags',
  read: { operation: 'admin_tag_get' },
  create: { operation: 'admin_tag_post' },
  title: { create: 'tag.form.title_new', edit: 'tag.form.title_edit', view: 'tag.form.title_view' },
  back: 'tag_index',
  editRoute: 'tag_edit',
  leaveKey: 'tag',
  initial: () => ({ color: '#112233', disabled: false, translations: [] }),
  sections: [
    { title: 'tag.form.section_label', fields: [labelField] },
    {
      title: 'tag.form.section_style',
      fields: [
        { type: 'color', name: 'color', label: 'tag.form.color' },
        { type: 'component', name: 'preview', component: {} },
        { type: 'switch', name: 'disabled', label: 'tag.form.disabled' },
      ],
    },
  ],
  update: { operation: 'admin_tag_patch' },
  delete: { operation: 'admin_tag_delete' },
  messages: {
    created: 'tag.notify.created',
    saved: 'tag.notify.saved',
    confirmDelete: 'tag.confirm.delete',
    deleted: 'tag.notify.deleted',
  },
  rowLabel: (item) => item.translations[0]?.label ?? '',
});

const t = (key: string, params: Record<string, unknown> = {}): string =>
  Object.keys(params).length ? `${key} ${JSON.stringify(params)}` : key;

const can: AdminCan = {
  canOperation: () => true,
  can: (action, _operation, item) => item?.permissions?.[action] !== false,
  hasRole: () => false,
};

/** Adresse de la liste reçue par le formulaire */
const LIST_QUERY = { search: 'été', page: '2' };

function screenWith(id: number | null, api: object = {}, screenDescriptor = descriptor) {
  const resource = createAdminResource<Tag>(api as unknown as ApiClient, t, '/admin/tags', id, {
    initial: () => descriptor.initial({}) as Tag,
    leaveKey: 'tag',
  });
  const router = { push: vi.fn(), replace: vi.fn() };
  const confirm = vi.fn().mockResolvedValue(true);
  const screen = createFormScreen(screenDescriptor, {
    t,
    can,
    confirm,
    router,
    resource,
    locales: ['fr', 'en', 'es'],
    currentLocale: 'fr',
    apiPrefix: '/api/v2',
    listQuery: () => LIST_QUERY,
  });
  return { screen, resource, router, confirm };
}

afterEach(() => leaveGuard.untrack('tag'));

describe('createFormScreen', () => {
  it('recopie la langue de l’interface dans les autres langues tant que la recopie, cochée à la création, le reste', async () => {
    const { screen, resource } = screenWith(null);
    await resource.load();
    const labels = () => ['fr', 'en', 'es'].map((locale) => screen.translation(labelField, locale));
    expect(screen.title.value).toBe('tag.form.title_new');
    expect(screen.copying.value).toBe(true);
    expect(screen.isCopied(labelField, 'en')).toBe(true);
    expect(screen.isCopied(labelField, 'fr')).toBe(false);

    screen.setTranslation(labelField, 'fr', 'Été');
    expect(labels()).toEqual(['Été', 'Été', 'Été']);

    screen.setCopying(false);
    expect(screen.isCopied(labelField, 'en')).toBe(false);
    screen.setTranslation(labelField, 'en', 'Summer');
    screen.setTranslation(labelField, 'fr', 'Été 2026');
    expect(labels()).toEqual(['Été 2026', 'Summer', 'Été']);

    screen.setCopying(true);
    expect(labels()).toEqual(['Été 2026', 'Été 2026', 'Été 2026']);
    expect(screen.translationPath(labelField, 'es')).toBe('translations[2].label');
  });

  it('suit les modifications non enregistrées', async () => {
    const { screen, resource } = screenWith(null);
    await resource.load();
    expect(screen.dirty.value).toBe(false);
    screen.setTranslation(labelField, 'fr', 'Été');
    expect(screen.dirty.value).toBe(true);
  });

  it('envoie les champs déclarés, langues dans l’ordre du site, puis ouvre l’édition du tag créé', async () => {
    const postResource = vi.fn().mockResolvedValue({
      data: { id: 9, color: '#112233', disabled: false, translations: [{ locale: 'fr', label: 'Été' }] },
      etag: '"v1"',
    });
    const { screen, resource, router } = screenWith(null, { postResource });
    const changed = vi.fn();
    const stop = onResourceChange('/admin/tags', changed);
    await resource.load();
    screen.setTranslation(labelField, 'fr', 'Été');
    screen.setCopying(false);
    screen.setTranslation(labelField, 'en', 'Summer');
    await screen.save();

    expect(postResource).toHaveBeenCalledWith('/admin/tags', {
      translations: [
        { locale: 'fr', label: 'Été' },
        { locale: 'en', label: 'Summer' },
        { locale: 'es', label: 'Été' },
      ],
      color: '#112233',
      disabled: false,
    });
    expect(router.replace).toHaveBeenCalledWith({ name: 'tag_edit', params: { id: '9' }, query: LIST_QUERY });
    expect(screen.isNew.value).toBe(false);
    expect(changed).toHaveBeenCalledOnce();
    stop();
  });

  it('ne recopie pas en édition tant que la recopie n’est pas cochée, et suit les droits de l’élément', async () => {
    const getResource = vi.fn().mockResolvedValue({
      data: {
        id: 4,
        color: '#000000',
        disabled: false,
        translations: [
          { locale: 'fr', label: 'Été' },
          { locale: 'en', label: 'Summer' },
        ],
        permissions: { edit: true, disable: true, delete: false },
      },
      etag: '"v1"',
    });
    const { screen, resource } = screenWith(4, { getResource });
    await resource.load();
    expect(screen.title.value).toBe('tag.form.title_edit {"id":"4","label":"Été"}');
    expect(screen.copying.value).toBe(false);
    screen.setTranslation(labelField, 'fr', 'Automne');
    expect(screen.translation(labelField, 'en')).toBe('Summer');
    expect(screen.translation(labelField, 'es')).toBe('');
    expect(screen.canEdit.value).toBe(true);
    expect(screen.canDelete.value).toBe(false);
  });

  it('titre en consultation un élément que l’utilisateur ne peut pas modifier', async () => {
    const getResource = vi.fn().mockResolvedValue({
      data: { id: 4, color: '#000000', disabled: false, translations: [], permissions: { edit: false } },
      etag: '"v1"',
    });
    const { screen, resource } = screenWith(4, { getResource });
    await resource.load();
    expect(screen.canEdit.value).toBe(false);
    expect(screen.title.value).toBe('tag.form.title_view {"id":"4","label":""}');
  });

  it('supprime après confirmation puis revient à la liste', async () => {
    const getResource = vi.fn().mockResolvedValue({
      data: { id: 4, color: '#000000', disabled: false, translations: [{ locale: 'fr', label: 'Été' }] },
      etag: '"v1"',
    });
    const remove = vi.fn().mockResolvedValue(undefined);
    const { screen, resource, router, confirm } = screenWith(4, { getResource, delete: remove });
    await resource.load();
    expect(screen.canDelete.value).toBe(true);
    await screen.remove();
    expect(confirm.mock.lastCall?.[0]).toMatchObject({ title: 'tag.confirm.delete {"label":"Été"}', tone: 'danger' });
    expect(remove).toHaveBeenCalledWith('/admin/tags/4', { ifMatch: '"v1"' });
    expect(router.push).toHaveBeenCalledWith({ name: 'tag_index', query: LIST_QUERY });
  });

  it('revient à la liste avec sa recherche, ses filtres et sa page', () => {
    const { screen, router } = screenWith(4);
    screen.back();
    expect(router.push).toHaveBeenCalledWith({ name: 'tag_index', query: LIST_QUERY });
  });

  describe('écriture faite ailleurs', () => {
    const loaded = (disabled: boolean, etag: string) => ({
      data: { id: 4, color: '#000000', disabled, translations: [{ locale: 'fr', label: 'Été' }] },
      etag,
    });

    it('recharge l’élément non modifié, avec sa nouvelle version', async () => {
      const getResource = vi
        .fn()
        .mockResolvedValueOnce(loaded(false, '"v1"'))
        .mockResolvedValueOnce(loaded(true, '"v2"'));
      const { screen, resource } = screenWith(4, { getResource });
      await resource.load();
      await screen.externalChange({ ids: [4] });
      expect(resource.etag.value).toBe('"v2"');
      expect(resource.data.value?.disabled).toBe(true);
      expect(resource.conflict.value).toBe(false);
    });

    it('signale le conflit sans écraser les modifications en cours', async () => {
      const getResource = vi.fn().mockResolvedValue(loaded(false, '"v1"'));
      const { screen, resource } = screenWith(4, { getResource });
      await resource.load();
      screen.setTranslation(labelField, 'fr', 'Automne');
      await screen.externalChange({ ids: [4] });
      expect(getResource).toHaveBeenCalledOnce();
      expect(resource.conflict.value).toBe(true);
      expect(screen.translation(labelField, 'fr')).toBe('Automne');
    });

    it('revient à la liste quand l’élément est supprimé, sans demander de confirmer le départ', async () => {
      const getResource = vi.fn().mockResolvedValue(loaded(false, '"v1"'));
      const { screen, resource, router } = screenWith(4, { getResource });
      await resource.load();
      screen.setTranslation(labelField, 'fr', 'Automne');
      await screen.externalChange({ ids: ['4'], deleted: true });
      expect(router.push).toHaveBeenCalledWith({ name: 'tag_index', query: LIST_QUERY });
      expect(leaveGuard.isDirty('tag')).toBe(false);
    });

    it('ignore ses propres écritures et celles des autres éléments', async () => {
      const getResource = vi.fn().mockResolvedValue(loaded(false, '"v1"'));
      const { screen, resource, router } = screenWith(4, { getResource });
      await resource.load();
      await screen.externalChange({ ids: [5], deleted: true });
      await screen.externalChange({ ids: [4], source: resource });
      expect(getResource).toHaveBeenCalledOnce();
      expect(router.push).not.toHaveBeenCalled();
    });
  });

  it('n’affiche une section on: edit que sur un élément enregistré, on: create qu’à la création, et n’envoie que leurs champs', async () => {
    const sectioned = defineFormScreen<Tag>({
      ...descriptor,
      sections: [
        { title: 'always', fields: [labelField] },
        { title: 'edit', on: 'edit', fields: [{ type: 'switch', name: 'disabled' }] },
        { title: 'create', on: 'create', fields: [{ type: 'color', name: 'color' }] },
      ],
    });
    const postResource = vi.fn().mockResolvedValue({
      data: { id: 9, color: '#112233', disabled: false, translations: [] },
      etag: '"v1"',
    });
    const created = screenWith(null, { postResource }, sectioned);
    expect(created.screen.sections.value.map((section) => section.title)).toEqual(['always', 'create']);
    await created.resource.load();
    await created.screen.save();
    expect(Object.keys(postResource.mock.calls[0][1])).toEqual(['translations', 'color']);

    const getResource = vi.fn().mockResolvedValue({
      data: { id: 4, color: '#112233', disabled: false, translations: [] },
      etag: '"v1"',
    });
    const edited = screenWith(4, { getResource }, sectioned);
    await edited.resource.load();
    expect(edited.screen.sections.value.map((section) => section.title)).toEqual(['always', 'edit']);
  });

  it('envoie un champ date en AAAA-MM-JJ, vide sans valeur', async () => {
    const dated = defineFormScreen<Tag>({
      ...descriptor,
      initial: () => ({ color: '#112233', disabled: false, translations: [], expiresAt: null }) as Partial<Tag>,
      sections: [{ title: 'expiry', fields: [{ type: 'date', name: 'expiresAt' }] }],
    });
    const getResource = vi.fn().mockResolvedValue({
      data: { id: 4, color: '#112233', disabled: false, translations: [], expiresAt: '2027-03-31T23:59:59+02:00' },
      etag: '"v1"',
    });
    const patchResource = vi.fn().mockResolvedValue({ data: { id: 4, translations: [] }, etag: '"v2"' });
    const { screen, resource } = screenWith(4, { getResource, patchResource }, dated);
    await resource.load();
    await screen.save();
    expect(patchResource.mock.calls[0][1]).toEqual({ expiresAt: '2027-03-31' });

    (resource.data.value as Record<string, unknown>).expiresAt = null;
    await screen.save();
    expect(patchResource.mock.calls[1][1]).toEqual({ expiresAt: '' });
  });

  it('appelle afterCreate avec l’élément créé avant d’ouvrir son édition, pas après une modification', async () => {
    const order: string[] = [];
    const afterCreate = vi.fn(() => {
      order.push('afterCreate');
    });
    const withCallback = defineFormScreen<Tag>({ ...descriptor, afterCreate });
    const created = { id: 9, color: '#112233', disabled: false, translations: [{ locale: 'fr', label: 'Été' }] };
    const postResource = vi.fn().mockResolvedValue({ data: created, etag: '"v1"' });
    const { screen, resource, router } = screenWith(null, { postResource }, withCallback);
    router.replace.mockImplementation(() => order.push('replace'));
    await resource.load();
    await screen.save();
    expect(afterCreate).toHaveBeenCalledWith(expect.objectContaining({ id: 9 }));
    expect(order).toEqual(['afterCreate', 'replace']);

    afterCreate.mockClear();
    const patchResource = vi.fn().mockResolvedValue({ data: created, etag: '"v2"' });
    const getResource = vi.fn().mockResolvedValue({ data: created, etag: '"v1"' });
    const edit = screenWith(9, { getResource, patchResource }, withCallback);
    await edit.resource.load();
    await edit.screen.save();
    expect(afterCreate).not.toHaveBeenCalled();
  });

  it('n’envoie pas un champ masqué par visibleWhen', async () => {
    const conditional = defineFormScreen<Tag>({
      ...descriptor,
      sections: [
        {
          title: 'style',
          fields: [
            { type: 'switch', name: 'disabled' },
            { type: 'color', name: 'color', visibleWhen: (data) => data.disabled === true },
          ],
        },
      ],
    });
    const postResource = vi.fn().mockResolvedValue({
      data: { id: 9, color: '#112233', disabled: false, translations: [] },
      etag: '"v1"',
    });
    const { screen, resource } = screenWith(null, { postResource }, conditional);
    await resource.load();
    await screen.save();
    expect(postResource.mock.calls[0][1]).toEqual({ disabled: false });
  });

  it('envoie les propriétés d’un composant avec submit, name sans names, rien sans submit ni masqué', async () => {
    const withComponents = defineFormScreen<Tag>({
      ...descriptor,
      sections: [
        {
          title: 'style',
          fields: [
            { type: 'component', name: 'color', component: {}, submit: true },
            { type: 'component', name: 'preview', component: {} },
            { type: 'component', name: 'tree', component: {}, submit: true, names: ['disabled', 'translations'] },
            { type: 'component', name: 'hidden', component: {}, submit: true, visibleWhen: () => false },
          ],
        },
      ],
    });
    const postResource = vi.fn().mockResolvedValue({
      data: { id: 9, color: '#112233', disabled: false, translations: [] },
      etag: '"v1"',
    });
    const { screen, resource } = screenWith(null, { postResource }, withComponents);
    await resource.load();
    await screen.save();
    expect(postResource.mock.calls[0][1]).toEqual({ color: '#112233', disabled: false, translations: [] });
  });

  it('envoie les valeurs construites par serialize, avec les IRI', async () => {
    const serialized = defineFormScreen<Tag>({
      ...descriptor,
      sections: [
        {
          title: 'style',
          fields: [
            {
              type: 'component',
              name: 'pages',
              component: {},
              submit: true,
              serialize: (data, iri) => ({ pages: [iri('/admin/pages', String(data.color))] }),
            },
          ],
        },
      ],
    });
    const postResource = vi.fn().mockResolvedValue({ data: { id: 9, translations: [] }, etag: '"v1"' });
    const { screen, resource } = screenWith(null, { postResource }, serialized);
    await resource.load();
    await screen.save();
    expect(postResource.mock.calls[0][1]).toEqual({ pages: ['/api/v2/admin/pages/#112233'] });
  });

  it('construit les IRI avec le préfixe de l’API', () => {
    const { screen } = screenWith(3);
    expect(screen.iri('/admin/mails', 3)).toBe('/api/v2/admin/mails/3');
  });

  it('sépare les sections wide, placées après les autres, et envoie leurs champs', async () => {
    const wide = defineFormScreen<Tag>({
      ...descriptor,
      sections: [
        { title: 'tree', wide: true, fields: [{ type: 'switch', name: 'disabled' }] },
        { title: 'label', fields: [labelField] },
        { title: 'pages', wide: true, on: 'edit', fields: [{ type: 'color', name: 'color' }] },
      ],
    });
    const postResource = vi.fn().mockResolvedValue({
      data: { id: 9, color: '#112233', disabled: false, translations: [] },
      etag: '"v1"',
    });
    const { screen, resource } = screenWith(null, { postResource }, wide);
    expect(screen.sections.value.map((section) => section.title)).toEqual(['label']);
    expect(screen.wideSections.value.map((section) => section.title)).toEqual(['tree']);
    await resource.load();
    await screen.save();
    expect(Object.keys(postResource.mock.calls[0][1])).toEqual(['disabled', 'translations']);
  });

  it('se passe de création et de suppression sans leurs textes', async () => {
    const readOnly = defineFormScreen<Tag>({
      ...descriptor,
      create: undefined,
      delete: undefined,
      editRoute: undefined,
      messages: { saved: 'tag.notify.saved' },
    });
    const getResource = vi.fn().mockResolvedValue({
      data: { id: 4, color: '#112233', disabled: false, translations: [] },
      etag: '"v1"',
    });
    const { screen, resource } = screenWith(4, { getResource }, readOnly);
    await resource.load();
    expect(screen.canDelete.value).toBe(false);
    expect(screen.canEdit.value).toBe(true);
  });

  it('consulte sans modifier un élément d’un écran sans update', async () => {
    const consultation = defineFormScreen<Tag>({
      ...descriptor,
      create: undefined,
      update: undefined,
      delete: undefined,
      editRoute: undefined,
      messages: {},
    });
    const getResource = vi.fn().mockResolvedValue({
      data: { id: 4, color: '#112233', disabled: false, translations: [], permissions: { edit: true } },
      etag: '"v1"',
    });
    const { screen, resource } = screenWith(4, { getResource }, consultation);
    await resource.load();
    expect(screen.canEdit.value).toBe(false);
    expect(screen.title.value).toBe('tag.form.title_view {"id":"4","label":""}');
  });
});

describe('createFormScreen, plusieurs champs d’une liste et actions du module', () => {
  type Mail = { id: number; title: string; translations: { locale: string; title: string; content: string }[] };

  const subject: TranslationsField = { type: 'translations', name: 'translations', field: 'title' };
  const content: TranslationsField = { type: 'translations', name: 'translations', field: 'content' };
  const mailDescriptor = defineFormScreen<Mail>({
    resource: '/admin/mails',
    read: { operation: 'admin_mail_get' },
    title: { create: 'mail.title', edit: 'mail.title', view: 'mail.title' },
    back: 'mail_index',
    leaveKey: 'mail',
    initial: () => ({ translations: [] }),
    sections: [{ title: 'mail.section', fields: [subject, content] }],
    update: { operation: 'admin_mail_patch' },
    messages: { saved: 'mail.saved' },
    actions: [
      {
        type: 'dialog',
        id: 'preview',
        label: 'mail.preview',
        icon: 'eye',
        operation: 'admin_mail_preview_post',
        component: {},
      },
      {
        type: 'post',
        id: 'test',
        label: 'mail.test',
        icon: 'send',
        operation: 'admin_mail_test_post',
        path: '/admin/mail_tests',
        body: (mail, context) => ({ mail: context.iri('/admin/mails', mail.id), locale: context.locale }),
        success: 'mail.sent',
      },
    ],
    rowLabel: (mail) => mail.title,
  });

  function mailScreen(
    api: Record<string, unknown>,
    operations: string[] = ['admin_mail_test_post', 'admin_mail_preview_post']
  ) {
    const resource = createAdminResource<Mail>(api as unknown as ApiClient, t, '/admin/mails', 3, {
      initial: () => ({ id: 0, title: '', translations: [] }),
      leaveKey: 'mail',
    });
    const screen = createFormScreen(mailDescriptor, {
      t,
      can: {
        ...can,
        canOperation: (name) =>
          !name.startsWith('admin_mail_') || operations.includes(name) || name === 'admin_mail_patch',
      },
      confirm: vi.fn(),
      router: { push: vi.fn(), replace: vi.fn() },
      resource,
      locales: ['fr', 'en'],
      currentLocale: 'fr',
      apiPrefix: '/api/v2',
      messageParams: { userEmail: 'camille@example.test' },
      api: api as unknown as ApiClient,
    });
    return { screen, resource };
  }

  const read = () =>
    vi.fn().mockResolvedValue({
      data: {
        id: 3,
        title: 'Bienvenue',
        translations: [
          { locale: 'fr', title: 'Bonjour', content: 'Texte' },
          { locale: 'en', title: 'Hello', content: 'Text' },
        ],
      },
      etag: '"v1"',
    });

  afterEach(() => leaveGuard.untrack('mail'));

  it('envoie une ligne par langue avec chaque champ de la liste', async () => {
    const patchResource = vi
      .fn()
      .mockResolvedValue({ data: { id: 3, title: 'Bienvenue', translations: [] }, etag: '"v2"' });
    const { screen, resource } = mailScreen({ getResource: read(), patchResource });
    await resource.load();
    screen.setTranslation(content, 'en', 'New text');
    await screen.save();
    expect(patchResource.mock.calls[0][1]).toEqual({
      translations: [
        { locale: 'fr', title: 'Bonjour', content: 'Texte' },
        { locale: 'en', title: 'Hello', content: 'New text' },
      ],
    });
  });

  it('montre les actions permises et envoie celle de type post avec la langue ouverte', async () => {
    const post = vi.fn().mockResolvedValue(undefined);
    const { screen, resource } = mailScreen({ getResource: read(), post }, ['admin_mail_test_post']);
    expect(screen.actions.value).toEqual([]);
    await resource.load();
    expect(screen.actions.value.map((action) => action.id)).toEqual(['test']);

    screen.activeLocale.value = 'en';
    await screen.runAction('test');
    expect(post).toHaveBeenCalledWith('/admin/mail_tests', { mail: '/api/v2/admin/mails/3', locale: 'en' });
    expect(screen.running.value).toBeNull();
  });

  it('ouvre puis ferme le dialogue d’une action', async () => {
    const { screen, resource } = mailScreen({ getResource: read() });
    await resource.load();
    await screen.runAction('preview');
    expect(screen.dialog.value).not.toBeNull();
    screen.closeDialog();
    expect(screen.dialog.value).toBeNull();
  });
});
