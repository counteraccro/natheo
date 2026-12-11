import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter, RouterView } from 'vue-router';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { leaveGuard } from '@/vue/Composables/Admin/leaveGuard';
import {
  patchBody,
  storedValue,
  SYSTEM_OPTIONS_LEAVE_KEY,
  useSystemOptions,
  type SystemOptions,
} from '@/vue/Composables/Admin/Option/useSystemOptions';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { notificationState } from '@/vue/Composables/Global/toast';
import { bootstrap } from '@tests/vue/Composables/Admin/support';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminOption, AdminOptionCategory } from '@/ts/Admin/Api/AdminOption.type';

const SITE: AdminOptionCategory = { id: 'site', title: 'Site', description: '', icon: 'globe', position: 10 };
const FOOTER: AdminOptionCategory = { id: 'footer', title: 'Pied', description: '', icon: 'footer', position: 20 };

const optionOf = (id: string, values: Partial<AdminOption> = {}): AdminOption => ({
  id,
  type: 'text',
  label: id,
  help: null,
  placeholder: null,
  required: false,
  value: '',
  translations: [],
  emptyFallback: false,
  choices: [],
  category: SITE,
  permissions: { edit: true, disable: false, delete: false },
  ...values,
});

async function setup(path = '/system-options', api: Partial<Record<keyof ApiClient, unknown>> = {}) {
  // Le serveur garde ses propres valeurs, modifiables par un autre compte
  const server = new Map<string, AdminOption>(
    [
      optionOf('footer_text', {
        type: 'textarea',
        value: null,
        translations: [
          { locale: 'fr', value: 'Texte' },
          { locale: 'en', value: '' },
        ],
        category: FOOTER,
      }),
      optionOf('site_name', { value: 'Nathéo' }),
      optionOf('site_open', { type: 'boolean', value: false }),
      optionOf('site_address', { type: 'url', value: 'https://a.fr' }),
    ].map((option) => [option.id, option])
  );
  const idOf = (url: string): string => url.split('/').pop() ?? '';
  const client = {
    getCollection: vi.fn(() => {
      const members = [...server.values()];
      return Promise.resolve({ members, total: members.length, page: 1, lastPage: 1 });
    }),
    getResource: vi.fn((url: string) => Promise.resolve({ data: server.get(idOf(url)), etag: '"v1"' })),
    patch: vi.fn((url: string, body: { value?: unknown; translations?: { locale: string; value: string }[] }) => {
      const current = server.get(idOf(url))!;
      const updated =
        body.translations !== undefined
          ? { ...current, translations: body.translations }
          : { ...current, value: body.value as string | boolean };
      server.set(current.id, updated);
      return Promise.resolve(updated);
    }),
    post: vi.fn(() => Promise.resolve({ resetAt: '2026-12-11T10:00:00+00:00' })),
    ...api,
  };
  const context = createAdminContext(bootstrap());
  Object.assign(context, { api: client as unknown as ApiClient });
  let state!: SystemOptions;
  const Screen = defineComponent({
    setup() {
      state = useSystemOptions();
      return () => h('div');
    },
  });
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [{ path: '/system-options', name: 'system_options', component: Screen }],
  });
  await router.push(path);
  // Rendu par RouterView, comme dans l'application, pour les gardes de l'écran
  const wrapper = mount(RouterView, {
    global: { plugins: [router], provide: { [ADMIN_CONTEXT as symbol]: context } },
  });
  await flushPromises();
  return { state, client, server, router, wrapper, context };
}

afterEach(() => {
  notificationState.items.splice(0);
  vi.restoreAllMocks();
});

describe('storedValue et patchBody', () => {
  it('donne les textes par langue d’une option traduisible et la valeur des autres', () => {
    const translated = optionOf('footer_text', { value: null, translations: [{ locale: 'fr', value: 'A' }] });
    expect(storedValue(translated)).toEqual({ fr: 'A' });
    expect(storedValue(optionOf('site_open', { value: true }))).toBe(true);
    expect(patchBody({ fr: 'A', en: '' })).toEqual({
      translations: [
        { locale: 'fr', value: 'A' },
        { locale: 'en', value: '' },
      ],
    });
    expect(patchBody(false)).toEqual({ value: false });
  });
});

describe('useSystemOptions', () => {
  it('classe les catégories par position et ouvre celle de l’adresse', async () => {
    const { state } = await setup('/system-options?category=footer');
    expect(state.categories.value.map((category) => category.id)).toEqual(['site', 'footer']);
    expect(state.category.value?.id).toBe('footer');
    expect(state.options.value.map((option) => option.id)).toEqual(['footer_text']);
  });

  it('ouvre la première catégorie sans paramètre ou pour une catégorie inconnue', async () => {
    const { state } = await setup('/system-options?category=inconnue');
    expect(state.category.value?.id).toBe('site');
    expect(state.hasForm.value).toBe(true);
  });

  it('enregistre un interrupteur dès le choix et le signale', async () => {
    const { state, client } = await setup();
    state.update(state.options.value[1], true);
    await flushPromises();
    expect(client.patch).toHaveBeenCalledWith('/admin/system_options/site_open', { value: true }, { ifMatch: '"v1"' });
    expect(state.saved.value).toBe('site_open');
    expect(state.changed.value).toEqual([]);
  });

  it('enregistre les champs modifiés par le bouton, une requête par option', async () => {
    const { state, client } = await setup();
    state.update(state.options.value[0], 'Mon site');
    expect(state.changed.value.map((option) => option.id)).toEqual(['site_name']);
    expect(leaveGuard.isDirty(SYSTEM_OPTIONS_LEAVE_KEY)).toBe(true);
    expect(client.patch).not.toHaveBeenCalled();

    await state.save();
    expect(client.patch).toHaveBeenCalledTimes(1);
    expect(state.changed.value).toEqual([]);
    expect(leaveGuard.isDirty(SYSTEM_OPTIONS_LEAVE_KEY)).toBe(false);
    expect(notificationState.items[0]).toMatchObject({ type: 'success' });
  });

  it('place les erreurs 422 sur le champ de l’option', async () => {
    const violation = { propertyPath: 'value', message: 'Adresse invalide' };
    const { state } = await setup('/system-options', {
      patch: vi.fn(() => Promise.reject(new ApiError(422, 'Invalide', null, { violations: [violation] }))),
    });
    state.update(state.options.value[2], 'pas une adresse');
    await state.save();
    expect(state.errors.messagesFor('site_address')).toEqual(['Adresse invalide']);
    expect(state.changed.value.map((option) => option.id)).toEqual(['site_address']);
  });

  it('signale une valeur changée par un autre compte, puis garde la saisie ou reprend la valeur enregistrée', async () => {
    const { state, server, client } = await setup();
    server.set('site_name', { ...server.get('site_name')!, value: 'Autre' });
    state.update(state.options.value[0], 'Mon site');
    await state.save();
    expect(client.patch).not.toHaveBeenCalled();
    expect(state.conflict.value).toMatchObject({ id: 'site_name', value: 'Autre' });

    state.takeTheirs();
    expect(state.conflict.value).toBeNull();
    expect(state.draft.value.site_name).toBe('Autre');
    expect(state.changed.value).toEqual([]);

    server.set('site_name', { ...server.get('site_name')!, value: 'Encore' });
    state.update(state.options.value[0], 'Le mien');
    await state.save();
    await state.keepMine();
    expect(client.patch).toHaveBeenCalledWith(
      '/admin/system_options/site_name',
      { value: 'Le mien' },
      { ifMatch: '"v1"' }
    );
    expect(state.conflict.value).toBeNull();
  });

  it('traite un 412 comme une valeur changée par un autre compte', async () => {
    const { state } = await setup('/system-options', {
      patch: vi.fn(() => Promise.reject(new ApiError(412, 'Version périmée'))),
    });
    state.update(state.options.value[0], 'Mon site');
    await state.save();
    expect(state.conflict.value?.id).toBe('site_name');
  });

  it('annule les modifications de la catégorie', async () => {
    const { state } = await setup();
    state.update(state.options.value[0], 'Mon site');
    state.reset();
    expect(state.draft.value.site_name).toBe('Nathéo');
    expect(state.changed.value).toEqual([]);
  });

  it('enregistre un texte traduit avec ses langues', async () => {
    const { state, client } = await setup('/system-options?category=footer');
    state.update(state.options.value[0], { fr: 'Texte', en: 'Text' });
    await state.save();
    expect(client.patch).toHaveBeenCalledWith(
      '/admin/system_options/footer_text',
      {
        translations: [
          { locale: 'fr', value: 'Texte' },
          { locale: 'en', value: 'Text' },
        ],
      },
      { ifMatch: '"v1"' }
    );
  });

  it('change de catégorie par l’adresse et oublie la saisie de la précédente', async () => {
    const { state, router } = await setup();
    state.open('footer');
    await flushPromises();
    expect(router.currentRoute.value.query.category).toBe('footer');
    expect(state.options.value.map((option) => option.id)).toEqual(['footer_text']);
    expect(state.draft.value.site_name).toBeUndefined();
  });

  it('garde la catégorie et la saisie quand le départ est refusé', async () => {
    const { state, router, context } = await setup();
    const confirmLeave = vi.spyOn(context.leave, 'confirmLeave').mockResolvedValue(false);
    state.update(state.options.value[0], 'Mon site');
    state.open('footer');
    await flushPromises();
    expect(confirmLeave).toHaveBeenCalled();
    expect(router.currentRoute.value.query.category).toBeUndefined();
    expect(state.draft.value.site_name).toBe('Mon site');
  });

  it('ne demande rien en rouvrant la catégorie affichée par défaut', async () => {
    const { state, router, context } = await setup();
    const confirmLeave = vi.spyOn(context.leave, 'confirmLeave').mockResolvedValue(false);
    state.update(state.options.value[0], 'Mon site');
    state.open(state.category.value!.id);
    await flushPromises();
    expect(confirmLeave).not.toHaveBeenCalled();
    expect(router.currentRoute.value.query.category).toBe(state.category.value!.id);
    expect(state.draft.value.site_name).toBe('Mon site');
  });

  it('cesse de suivre la saisie quand l’écran est quitté', async () => {
    const { state, wrapper } = await setup();
    state.update(state.options.value[0], 'Mon site');
    wrapper.unmount();
    expect(leaveGuard.isDirty(SYSTEM_OPTIONS_LEAVE_KEY)).toBe(false);
  });
});
