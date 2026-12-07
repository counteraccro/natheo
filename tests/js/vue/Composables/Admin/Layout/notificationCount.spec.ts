import { describe, expect, it, vi } from 'vitest';
import { flushPromises } from '@vue/test-utils';
import { createNotificationCount, NOTIFICATIONS_RESOURCE } from '@/vue/Composables/Admin/Layout/notificationCount';
import { notifyResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';

const apiWith = (total: number) => ({
  getCollection: vi.fn(() => Promise.resolve({ members: [], total, page: 1, lastPage: 1 })),
});

describe('createNotificationCount', () => {
  it('part du nombre du démarrage puis relit les non lues', async () => {
    const api = apiWith(5);
    const count = createNotificationCount(api, 2, true);
    expect(count.unread.value).toBe(2);
    await count.refresh();
    expect(api.getCollection).toHaveBeenCalledWith(NOTIFICATIONS_RESOURCE, { read: 'false', itemsPerPage: 1 });
    expect(count.unread.value).toBe(5);
  });

  it('relit après une écriture annoncée sur les notifications', async () => {
    const api = apiWith(0);
    const count = createNotificationCount(api, 3, true);
    notifyResourceChange(NOTIFICATIONS_RESOURCE, { ids: [1] });
    await flushPromises();
    expect(count.unread.value).toBe(0);
  });

  it('n’appelle pas l’API quand les notifications sont arrêtées', async () => {
    const api = apiWith(4);
    const count = createNotificationCount(api, 0, false);
    await count.refresh();
    expect(api.getCollection).not.toHaveBeenCalled();
  });

  it('garde le dernier nombre quand la lecture échoue', async () => {
    const count = createNotificationCount({ getCollection: vi.fn(() => Promise.reject(new Error('réseau'))) }, 3, true);
    await count.refresh();
    expect(count.unread.value).toBe(3);
  });
});
