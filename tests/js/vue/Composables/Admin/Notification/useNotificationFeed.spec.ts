import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter } from 'vue-router';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { createNotificationCount } from '@/vue/Composables/Admin/Layout/notificationCount';
import { useConfirm } from '@/vue/Composables/Admin/useConfirm';
import { useNotificationFeed, type NotificationFeed } from '@/vue/Composables/Admin/Notification/useNotificationFeed';
import * as toast from '@/vue/Composables/Global/toast';
import { bootstrap } from '@tests/vue/Composables/Admin/support';
import type { ApiClient, ApiQuery } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminNotification } from '@/ts/Admin/Api/AdminNotification.type';

const Empty = { render: () => null };

const notificationOf = (id: number, read: boolean, link: AdminNotification['link'] = null): AdminNotification => ({
  id,
  level: 'info',
  category: 'comment',
  title: `Notification ${id}`,
  text: '',
  link,
  read,
  createdAt: new Date().toISOString(),
});

async function setup(path: string) {
  const store = [
    notificationOf(1, false, { module: 'comment', id: 12, href: null }),
    notificationOf(2, false),
    notificationOf(3, true),
  ];
  const getCollection = vi.fn((_resource: string, query: ApiQuery = {}) => {
    const members = store.filter((item) => query.read !== 'false' || !item.read);
    const size = Number(query.itemsPerPage);
    return Promise.resolve({ members: members.slice(0, size), total: members.length, page: 1, lastPage: 1 });
  });
  const patch = vi.fn((resource: string, body: { read: boolean }) => {
    const item = store.find((candidate) => resource.endsWith(`/${candidate.id}`));
    if (item) item.read = body.read;
    return Promise.resolve(item);
  });
  const del = vi.fn((resource: string) => {
    store.splice(
      store.findIndex((candidate) => resource.endsWith(`/${candidate.id}`)),
      1
    );
    return Promise.resolve(null);
  });
  const post = vi.fn(() => {
    const updated = store.filter((item) => !item.read).length;
    store.forEach((item) => (item.read = true));
    return Promise.resolve({ updated });
  });
  const api = { getCollection, patch, delete: del, post } as unknown as ApiClient;
  const data = bootstrap();
  const context = createAdminContext({ ...data, options: { ...data.options, notifications: false } });
  Object.assign(context, { api, notifications: createNotificationCount(api, 2, true) });
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/notifications', name: 'notifications', component: Empty },
      { path: '/comments/:id', name: 'comment_edit', component: Empty },
    ],
  });
  await router.push(path);
  let feed!: NotificationFeed;
  mount(
    defineComponent({
      setup() {
        feed = useNotificationFeed();
        return () => h('div');
      },
    }),
    { global: { plugins: [router], provide: { [ADMIN_CONTEXT as symbol]: context } } }
  );
  await flushPromises();
  return { feed, router, getCollection, patch, del, post };
}

describe('useNotificationFeed', () => {
  afterEach(() => vi.restoreAllMocks());

  it('lit les non lues quand l’adresse le demande, avec le total de toutes les notifications', async () => {
    const { feed, getCollection } = await setup('/notifications?read=false');
    expect(feed.unreadOnly.value).toBe(true);
    expect(feed.items.value.map((item) => item.id)).toEqual([1, 2]);
    expect(feed.total.value).toBe(3);
    expect(getCollection).toHaveBeenCalledWith('/admin/notifications', { page: 1, itemsPerPage: 30, read: 'false' });
  });

  it('garde le filtre dans l’adresse et vide la sélection', async () => {
    const { feed, router } = await setup('/notifications');
    feed.toggleSelected(3);
    await feed.setUnreadOnly(true);
    await flushPromises();
    expect(router.currentRoute.value.query).toEqual({ read: 'false' });
    expect(feed.selected.value).toEqual([]);
  });

  it('n’envoie que les notifications à changer', async () => {
    const { feed, patch } = await setup('/notifications');
    await feed.setRead([2, 3], true);
    expect(patch).toHaveBeenCalledTimes(1);
    expect(patch).toHaveBeenCalledWith('/admin/notifications/2', { read: true });
  });

  it('annonce le nombre de notifications modifiées', async () => {
    const { feed } = await setup('/notifications');
    const notify = vi.spyOn(toast, 'notify');
    expect(await feed.setRead([2, 3], true)).toBe(true);
    expect(notify).toHaveBeenCalledWith('success', 'notification.screen.marked_read');
    expect(notify.mock.calls).toHaveLength(1);
  });

  it('n’annonce pas de succès quand une requête échoue', async () => {
    const { feed, patch } = await setup('/notifications');
    patch.mockRejectedValueOnce(new Error('réseau'));
    const notify = vi.spyOn(toast, 'notify');
    expect(await feed.setRead([1, 2], true)).toBe(false);
    expect(notify.mock.calls.map(([type]) => type)).toEqual(['danger']);
  });

  it('ne saute pas de page quand le chargement de la suivante échoue', async () => {
    const { feed, getCollection } = await setup('/notifications');
    getCollection.mockRejectedValueOnce(new Error('réseau'));
    await feed.loadMore();
    await feed.loadMore();
    const pages = getCollection.mock.calls.map(([, query]) => query?.page);
    expect(pages.slice(-2)).toEqual([2, 2]);
  });

  it('supprime après confirmation seulement', async () => {
    const { feed, del } = await setup('/notifications');
    const refused = feed.remove([2]);
    expect(useConfirm().current.value?.message).toBeDefined();
    useConfirm().answer(false);
    await refused;
    expect(del).not.toHaveBeenCalled();

    const accepted = feed.remove([2]);
    useConfirm().answer(true);
    await accepted;
    await flushPromises();
    expect(del).toHaveBeenCalledWith('/admin/notifications/2');
    expect(feed.items.value.map((item) => item.id)).toEqual([1, 3]);
  });

  it('marque tout comme lu', async () => {
    const { feed, post } = await setup('/notifications?read=false');
    await feed.readAll();
    await flushPromises();
    expect(post).toHaveBeenCalledWith('/admin/notification_readings', {});
    expect(feed.items.value).toEqual([]);
  });

  it('marque lue puis ouvre l’élément lié dans son écran', async () => {
    const { feed, router, patch } = await setup('/notifications');
    await feed.follow(feed.items.value[0]);
    await flushPromises();
    expect(patch).toHaveBeenCalledWith('/admin/notifications/1', { read: true });
    expect(router.currentRoute.value.fullPath).toBe('/comments/12');
  });
});
