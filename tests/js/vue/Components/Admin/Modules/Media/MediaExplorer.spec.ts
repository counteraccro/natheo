import { describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter } from 'vue-router';
import MediaExplorer from '@admin/Modules/Media/MediaExplorer.vue';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { UI_LABELS } from '@/vue/Composables/Admin/Ui/useUiLabels';
import { bootstrap } from '@tests/vue/Composables/Admin/support';
import { labels } from '@tests/vue/Components/Admin/Ui/support';
import { apiStub, folderOf, mediaOf } from '@tests/vue/Composables/Admin/Media/support';
import { formatSize } from '@/vue/Composables/Admin/Media/mediaFormat';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';

const t = (key: string, params: Record<string, unknown> = {}): string =>
  Object.keys(params).length ? `${key} ${JSON.stringify(params)}` : key;

const photos = folderOf(1, { name: 'Photos', mediaCount: 2, previewUrls: ['/t/1.webp'] });
const beach = mediaOf(10, { title: 'Plage', usageCount: 2 });
const doc = mediaOf(11, { title: 'Tarifs', type: 'file', extension: 'pdf', alt: null });

async function mountExplorer(path: string = '/media', defaultLocale: string = 'fr') {
  const stub = apiStub((route, query) => {
    if (query.tree) return { members: [photos] };
    if (query.itemsPerPage === 1) return { members: [], total: 1 };
    if (route === '/admin/media_folders') return { members: [photos] };
    if (route === '/admin/media_usages') return { members: [{ type: 'page_text', id: 4, title: 'Accueil' }] };
    return { members: [beach, doc], total: 2 };
  });
  (stub.mock as Record<string, unknown>).getResource = vi.fn(async () => ({
    data: {
      ...beach,
      translations: [
        { locale: 'fr', title: 'Plage', alt: '' },
        { locale: 'en', title: 'Beach', alt: '' },
      ],
    },
    etag: '"v1"',
  }));
  const context = {
    ...createAdminContext({ ...bootstrap(), defaultLocale }),
    t,
    can: { canOperation: () => true, can: () => true, hasRole: () => true },
    api: stub.api as ApiClient,
  };
  const router = createRouter({
    history: createMemoryHistory('/admin/fr/'),
    routes: [{ path: '/media', name: 'media', component: MediaExplorer }],
  });
  await router.push(path);
  const wrapper = mount(MediaExplorer, {
    attachTo: document.body,
    global: {
      plugins: [router],
      provide: { [ADMIN_CONTEXT as symbol]: context, [UI_LABELS as symbol]: labels },
      stubs: { teleport: true },
    },
  });
  await flushPromises();
  return { wrapper, router, ...stub };
}

describe('MediaExplorer', () => {
  it('montre les dossiers, la planche et les repères des médias', async () => {
    const { wrapper } = await mountExplorer();
    const rail = wrapper.find('nav[aria-label="media.rail.label"]');
    expect(rail.text()).toContain('Photos');
    expect(wrapper.text()).toContain(
      `media.rail.library ${JSON.stringify({ count: 12, size: formatSize(3000, 'fr') })}`
    );
    expect(wrapper.find('ul[aria-label="media.explorer.folders"]').text()).toContain('Photos');
    const plate = wrapper.find('ul[aria-label="media.explorer.medias"]');
    expect(plate.text()).toContain('Plage');
    expect(plate.text()).toContain('PDF');
    expect(plate.findAll('[title]').map((node) => node.attributes('title'))).toContain(
      'media.explorer.used_by {"count":2}'
    );
    expect(plate.find('[title="media.explorer.missing_alt"]').exists()).toBe(true);
    wrapper.unmount();
  });

  it('affiche la barre de sélection en cochant un média', async () => {
    const { wrapper } = await mountExplorer();
    const box = wrapper
      .findAll('input[type="checkbox"]')
      .find((input) => input.attributes('aria-label') === 'media.explorer.select {"name":"Plage"}');
    await box!.trigger('click');
    expect(wrapper.find('[aria-label="media.bulk.label"]').text()).toContain('media.bulk.move');
    wrapper.unmount();
  });

  it('ouvre le média de l’adresse dans le panneau, avec ses usages', async () => {
    const { wrapper, mock } = await mountExplorer('/media?media=10');
    expect((mock as Record<string, ReturnType<typeof vi.fn>>).getResource).toHaveBeenCalledWith('/admin/medias/10');
    const panel = wrapper.find('aside[aria-labelledby="media-detail-10"]');
    expect(panel.text()).toContain('Plage');
    expect(panel.find('a[href="/admin/fr/page/update/4"]').text()).toContain('Accueil');
    wrapper.unmount();
  });

  it('ouvre l’onglet de la langue par défaut, au titre obligatoire, et la nomme dans les autres', async () => {
    const { wrapper } = await mountExplorer('/media?media=10', 'en');
    const panel = wrapper.find('aside[aria-labelledby="media-detail-10"]');
    const opened = panel.findAll('[role="tabpanel"]').find((item) => item.isVisible())!;
    expect((opened.find('input').element as HTMLInputElement).value).toBe('Beach');
    expect(opened.text()).not.toContain('media.detail.title_help');
    expect(opened.text()).toContain(labels.field.required);
    await panel
      .findAll('[role="tab"]')
      .find((tab) => tab.text() === 'Français')!
      .trigger('click');
    const french = panel.findAll('[role="tabpanel"]').find((item) => item.isVisible())!;
    expect(french.text()).toContain('media.detail.title_help {"language":"anglais"}');
    expect(french.text()).not.toContain(labels.field.required);
    wrapper.unmount();
  });

  it('passe en liste par l’adresse', async () => {
    const { wrapper, router } = await mountExplorer();
    await wrapper.find('button[aria-label="media.explorer.view_list"]').trigger('click');
    await flushPromises();
    expect(router.currentRoute.value.query).toEqual({ view: 'list' });
    expect(wrapper.find('table').text()).toContain('Tarifs');
    wrapper.unmount();
  });
});
