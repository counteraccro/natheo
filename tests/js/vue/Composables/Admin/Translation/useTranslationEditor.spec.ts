import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter, RouterView } from 'vue-router';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { leaveGuard } from '@/vue/Composables/Admin/leaveGuard';
import { useConfirm } from '@/vue/Composables/Admin/useConfirm';
import {
  keyOfViolation,
  TRANSLATION_LEAVE_KEY,
  useTranslationEditor,
  type TranslationEditor,
} from '@/vue/Composables/Admin/Translation/useTranslationEditor';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { notificationState } from '@/vue/Composables/Global/toast';
import { bootstrap } from '@tests/vue/Composables/Admin/support';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminTranslationMessage } from '@/ts/Admin/Api/AdminTranslation.type';

const messageOf = (key: string, values: Partial<AdminTranslationMessage> = {}): AdminTranslationMessage => ({
  domain: 'tag',
  locale: 'en',
  key,
  value: key + ' en',
  sourceValue: key + ' en',
  referenceValue: key + ' fr',
  parameters: [],
  untranslated: false,
  overridden: false,
  orphan: false,
  updatedAt: null,
  updatedBy: null,
  ...values,
});

async function setup(path = '/translations/tag', api: Partial<Record<keyof ApiClient, unknown>> = {}) {
  const server = new Map<string, AdminTranslationMessage>(
    [messageOf('tag.a'), messageOf('tag.b', { value: null, untranslated: true })].map((message) => [
      message.key,
      message,
    ])
  );
  const statistic = (locale: string, untranslated: number) => ({
    locale,
    total: 2,
    untranslated,
    overridden: 0,
    orphan: 0,
  });
  const client = {
    get: vi.fn(() =>
      Promise.resolve({ domain: 'tag', locales: [statistic('fr', 0), statistic('en', 1), statistic('es', 0)] })
    ),
    getResource: vi.fn((url: string) =>
      Promise.resolve({
        data: {
          domain: 'tag',
          ...statistic(url.split('/').pop() ?? '', 1),
          referenceLocale: 'fr',
          updatedAt: null,
        },
        etag: '"v1"',
      })
    ),
    getCollection: vi.fn(() => {
      const members = [...server.values()];
      return Promise.resolve({ members, total: members.length, page: 1, lastPage: 1 });
    }),
    patch: vi.fn((_url: string, body: { messages: { key: string; value: string }[] }) => {
      body.messages.forEach(({ key, value }) =>
        server.set(key, { ...server.get(key)!, value, overridden: true, untranslated: false })
      );
      return Promise.resolve({});
    }),
    delete: vi.fn(() => Promise.resolve()),
    ...api,
  };
  const context = createAdminContext(bootstrap());
  Object.assign(context, { api: client as unknown as ApiClient });
  const reloadDomain = vi.spyOn(context.translator, 'reloadDomain').mockResolvedValue();
  let state!: TranslationEditor;
  const Screen = defineComponent({
    setup() {
      state = useTranslationEditor();
      return () => h('div');
    },
  });
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [{ path: '/translations/:domain', name: 'translation_edit', component: Screen }],
  });
  await router.push(path);
  const wrapper = mount(RouterView, {
    global: { plugins: [router], provide: { [ADMIN_CONTEXT as symbol]: context } },
  });
  await flushPromises();
  return { state, client, server, router, wrapper, reloadDomain };
}

afterEach(() => {
  notificationState.items.splice(0);
  vi.restoreAllMocks();
});

describe('keyOfViolation', () => {
  it('retrouve la clé envoyée à la position du chemin', () => {
    expect(keyOfViolation('messages[1].value', ['a', 'b'])).toBe('b');
    expect(keyOfViolation('messages', ['a'])).toBe('');
    expect(keyOfViolation('messages[5].key', ['a'])).toBe('');
  });
});

describe('useTranslationEditor', () => {
  it('ouvre la première langue qui a des clés à traduire, sinon celle de l’adresse', async () => {
    const { state, client } = await setup();
    expect(state.locale.value).toBe('en');
    expect(client.getCollection).toHaveBeenCalledWith(
      '/admin/translation_sets/tag/en/messages',
      { search: undefined, state: undefined, page: 1, itemsPerPage: expect.any(Number) },
      expect.anything()
    );
    const other = await setup('/translations/tag?language=es');
    expect(other.state.locale.value).toBe('es');
  });

  it('garde la saisie en attente et la protège jusqu’à son enregistrement en un lot', async () => {
    const { state, client, reloadDomain } = await setup();
    const [first, second] = state.messages.value;
    state.update(first, 'A');
    state.update(second, 'B');
    expect(state.changed.value).toEqual(['tag.a', 'tag.b']);
    expect(state.isPending(first)).toBe(true);
    expect(leaveGuard.isDirty(TRANSLATION_LEAVE_KEY)).toBe(true);

    state.update(first, first.value!);
    expect(state.changed.value).toEqual(['tag.b']);

    await state.save();
    expect(client.patch).toHaveBeenCalledWith(
      '/admin/translation_sets/tag/en',
      { messages: [{ key: 'tag.b', value: 'B' }] },
      { ifMatch: '"v1"' }
    );
    expect(state.changed.value).toEqual([]);
    expect(state.valueOf(state.messages.value[1])).toBe('B');
    expect(leaveGuard.isDirty(TRANSLATION_LEAVE_KEY)).toBe(false);
    expect(reloadDomain).not.toHaveBeenCalled();
    expect(notificationState.items[0]).toMatchObject({ type: 'success' });
  });

  it('recharge les textes de l’interface après un enregistrement dans sa langue', async () => {
    const { state, reloadDomain } = await setup('/translations/tag?language=fr');
    state.update(state.messages.value[0], 'A');
    await state.save();
    expect(reloadDomain).toHaveBeenCalledWith('tag');
  });

  it('place les erreurs 422 sur la clé envoyée', async () => {
    const violation = { propertyPath: 'messages[0].value', message: 'Paramètre manquant' };
    const { state } = await setup('/translations/tag', {
      patch: vi.fn(() => Promise.reject(new ApiError(422, 'Invalide', null, { violations: [violation] }))),
    });
    state.update(state.messages.value[1], 'B');
    await state.save();
    expect(state.errors.messagesFor('tag.b')).toEqual(['Paramètre manquant']);
    expect(state.changed.value).toEqual(['tag.b']);
  });

  it('signale un enregistrement d’un autre compte, puis garde ou abandonne la saisie', async () => {
    const { state, server } = await setup('/translations/tag', {
      patch: vi.fn(() => Promise.reject(new ApiError(412, 'Version périmée'))),
    });
    state.update(state.messages.value[0], 'Le mien');
    server.set('tag.a', { ...server.get('tag.a')!, value: 'Le sien' });
    await state.save();
    expect(state.conflict.value).toBe(true);
    expect(state.theirs(state.messages.value[0])).toBe('Le sien');
    expect(state.valueOf(state.messages.value[0])).toBe('Le mien');

    state.keepMine();
    expect(state.conflict.value).toBe(false);
    expect(state.theirs(state.messages.value[0])).toBeNull();
    expect(state.changed.value).toEqual(['tag.a']);

    state.dropMine();
    expect(state.changed.value).toEqual([]);
  });

  it('revient à la valeur livrée après confirmation', async () => {
    const { state, client } = await setup();
    const { answer } = useConfirm();
    const refused = state.revert(state.messages.value[0]);
    answer(false);
    await refused;
    expect(client.delete).not.toHaveBeenCalled();

    const accepted = state.revert(state.messages.value[0]);
    answer(true);
    await accepted;
    expect(client.delete).toHaveBeenCalledWith('/admin/translation_sets/tag/en/overrides/tag.a');
  });

  it('demande confirmation avant de changer de langue avec une saisie en attente', async () => {
    const { state, router, wrapper } = await setup();
    const { answer, current } = useConfirm();
    state.update(state.messages.value[0], 'A');
    state.openLocale('es');
    await flushPromises();
    expect(current.value).not.toBeNull();
    answer(false);
    await flushPromises();
    expect(router.currentRoute.value.query.language).toBeUndefined();
    wrapper.unmount();
  });
});
