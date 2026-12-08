import { describe, expect, it } from 'vitest';
import { groupByDay, notificationDay, notificationTime } from '@/vue/Composables/Admin/Notification/notificationDays';
import type { AdminNotification } from '@/ts/Admin/Api/AdminNotification.type';

const now = new Date(2026, 11, 8, 10, 30);
const at = (days: number, hour = 9): string => new Date(2026, 11, 8 - days, hour, 5).toISOString();
const notificationOf = (id: number, createdAt: string | null): AdminNotification => ({
  id,
  level: 'info',
  category: 'page',
  title: `Notification ${id}`,
  text: '',
  link: null,
  read: false,
  createdAt,
});

describe('notificationDays', () => {
  it('classe une date par jour calendaire, pas par tranche de 24 heures', () => {
    expect(notificationDay(at(0, 0), now)).toBe('today');
    expect(notificationDay(at(1, 23), now)).toBe('yesterday');
    expect(notificationDay(at(6), now)).toBe('week');
    expect(notificationDay(at(7), now)).toBe('older');
    expect(notificationDay(null, now)).toBe('older');
  });

  it('regroupe dans l’ordre des jours en gardant l’ordre des notifications, sans groupe vide', () => {
    const items = [notificationOf(1, at(0)), notificationOf(2, at(0)), notificationOf(3, at(9))];
    expect(groupByDay(items, now).map((group) => [group.day, group.items.map((item) => item.id)])).toEqual([
      ['today', [1, 2]],
      ['older', [3]],
    ]);
  });

  it('donne l’heure pour aujourd’hui et hier, la date courte au-delà', () => {
    expect(notificationTime(at(1, 14), 'fr', now)).toBe('14:05');
    expect(notificationTime(at(3), 'fr', now)).toBe('5 déc.');
    expect(notificationTime(null, 'fr', now)).toBe('');
  });
});
