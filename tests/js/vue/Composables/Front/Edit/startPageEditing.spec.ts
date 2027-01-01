import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';
import { flushPromises } from '@vue/test-utils';
import { mountFront } from '@tests/vue/Components/Front/support';
import { EDIT, previewOf, stubEditApi } from '@tests/vue/Composables/Front/Edit/support';
import { startPageEditing } from '@/vue/Composables/Front/Edit/startPageEditing';
import { usePageEditing } from '@/vue/Composables/Front/Edit/usePageEditing';
import { usePage } from '@/vue/Composables/Front/usePage';
import { usePageBlocks } from '@/vue/Composables/Front/usePageBlocks';
import type { PageEditing } from '@/ts/Front/PageEditing.type';

let wrapper: ReturnType<typeof mountFront> | null = null;

/** Page du site qui montre le titre et le bloc de l'aperçu, avec l'édition démarrée */
async function mountEditing(datas = {}) {
  let editing: PageEditing | null = null;
  let blockMounts = 0;
  const Block = defineComponent({
    props: { html: { type: String, default: '' } },
    setup(props) {
      blockMounts++;
      return () => h('p', { class: 'block' }, props.html);
    },
  });
  const Page = defineComponent({
    setup() {
      editing = startPageEditing();
      const { data } = usePage();
      const { blocks } = usePageBlocks(data, { text: Block });
      const current = usePageEditing();
      return () => [
        h('h1', data.value?.title),
        ...blocks.value.map((block) =>
          h(Block, { key: block.position, html: (block.content?.content as { html: string } | undefined)?.html })
        ),
        h('small', String(current.value === editing)),
      ];
    },
  });
  wrapper = mountFront(
    Page,
    {},
    { edit: EDIT, preview: previewOf('En ligne'), userToken: 'session', locales: ['fr', 'en'], ...datas }
  );
  await flushPromises();
  return { editing: editing as unknown as PageEditing, page: wrapper, mounts: () => blockMounts };
}

afterEach(() => {
  wrapper?.unmount();
  wrapper = null;
  vi.useRealTimers();
  vi.unstubAllGlobals();
});

describe('startPageEditing', () => {
  it('charge la page, les droits et les libellés sans relire l’aperçu servi avec la page', async () => {
    const { calls } = stubEditApi();
    const { editing, page } = await mountEditing();
    expect(editing.ready.value).toBe(true);
    expect(page.find('small').text()).toBe('true');
    expect([editing.title.value, editing.textAt(1), editing.textAt(2)]).toEqual(['Accueil', '# Bonjour', '']);
    expect(editing.t('admin_ui.essai')).toBe('Essai');
    expect(editing.context.can.canOperation('admin_media_get')).toBe(true);
    expect(editing.context.can.canOperation('admin_media_post')).toBe(false);
    expect(calls.some((call) => call.includes('page_previews'))).toBe(false);
    expect(page.find('h1').text()).toBe('En ligne');
  });

  it('montre la saisie après la sauvegarde automatique, sans recréer le bloc', async () => {
    vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] });
    const { calls, json } = stubEditApi({
      'GET /admin/page_previews/4': () => json({ id: 4, ...previewOf('Saisie', '<p>Suite</p>', -1) }),
    });
    const { editing, page, mounts } = await mountEditing();
    editing.title.value = 'Saisie';
    editing.setTextAt(1, 'Suite');
    await flushPromises();
    await vi.advanceTimersByTimeAsync(2100);
    await flushPromises();
    expect(calls).toContain('GET /admin/page_previews/4?locale=fr&revision=31');
    expect(page.find('h1').text()).toBe('Saisie');
    expect(page.find('.block').text()).toBe('<p>Suite</p>');
    expect(mounts()).toBe(1);
  });

  it('relit l’aperçu une seule fois après un enregistrement et dans la langue choisie', async () => {
    const { calls } = stubEditApi();
    const { editing } = await mountEditing();
    editing.headerImage.value = '/image.png';
    expect(await editing.editor.save()).toBe(true);
    await flushPromises();
    const previews = () => calls.filter((call) => call.includes('page_previews'));
    expect(previews()).toEqual(['GET /admin/page_previews/4?locale=fr']);
    editing.locale.value = 'en';
    await flushPromises();
    expect(editing.title.value).toBe('Home');
    expect(previews()).toHaveLength(2);
    expect(previews()[1]).toContain('locale=en');
  });

  it('montre une sauvegarde restaurée', async () => {
    const { calls, json } = stubEditApi({
      'GET /admin/page_revisions/12': () => json({ id: 12, translations: [{ locale: 'fr', title: 'Restauré' }] }),
    });
    const { editing } = await mountEditing();
    expect(await editing.editor.restore(12)).toBe(true);
    await flushPromises();
    expect(editing.title.value).toBe('Restauré');
    expect(calls.filter((call) => call.includes('page_previews'))).toEqual([
      'GET /admin/page_previews/4?locale=fr&revision=12',
    ]);
  });

  it('laisse un bloc à son emplacement quand le précédent est vide', async () => {
    stubEditApi();
    const preview = previewOf('En ligne');
    preview.page.render = 'one_two_block';
    preview.page.contents[0].position = 3;
    let sizes: string[] = [];
    const Page = defineComponent({
      setup() {
        const { data } = usePage();
        const { blocks } = usePageBlocks(data, { text: Page });
        return () => {
          sizes = blocks.value.map((block) => `${block.position} ${block.size}`);
          return null;
        };
      },
    });
    wrapper = mountFront(Page, {}, { edit: EDIT, preview });
    await flushPromises();
    expect(sizes).toEqual(['3 half']);
  });

  it('garde l’aperçu précédent quand sa lecture échoue', async () => {
    const { json } = stubEditApi({ 'GET /admin/page_previews/4': () => json({ title: 'Erreur' }, 500) });
    const { editing, page } = await mountEditing();
    await editing.refreshPreview();
    expect(editing.previewError.value).not.toBeNull();
    expect(editing.refreshing.value).toBe(false);
    expect(page.find('h1').text()).toBe('En ligne');
  });

  it('demande confirmation au départ tant que des modifications ne sont pas enregistrées', async () => {
    stubEditApi();
    const { editing } = await mountEditing();
    const leave = () => {
      const event = new Event('beforeunload', { cancelable: true });
      window.dispatchEvent(event);
      return event.defaultPrevented;
    };
    expect(leave()).toBe(false);
    editing.title.value = 'Saisie';
    expect(leave()).toBe(true);
    wrapper?.unmount();
    wrapper = null;
    expect(leave()).toBe(false);
  });

  it('renouvelle un token expiré sans recharger la page', async () => {
    const { calls, json, fetcher } = stubEditApi({
      'GET /fr/session-token': () => json({ accessToken: 'suivant', expiresAt: '2099-01-01T00:00:00+00:00' }),
    });
    await mountEditing({ edit: { ...EDIT, expiresAt: '2020-01-01T00:00:00+00:00' } });
    expect(calls.filter((call) => call.includes('session-token'))).toHaveLength(1);
    const call = fetcher.mock.calls.find(([url]) => String(url).includes('/admin/pages/4'));
    expect(new Headers(call?.[1]?.headers).get('Authorization')).toBe('Bearer suivant');
  });

  it('refuse de démarrer hors du mode édition', () => {
    vi.spyOn(console, 'warn').mockImplementation(() => undefined);
    const Page = defineComponent({
      setup() {
        startPageEditing();
        return () => null;
      },
    });
    expect(() => mountFront(Page, {})).toThrow('hors du mode édition');
  });
});
