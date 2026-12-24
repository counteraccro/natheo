import { afterEach, describe, expect, it } from 'vitest';
import { leaveGuard } from '@/vue/Composables/Admin/leaveGuard';

const KEY = 'leave_guard_spec';

afterEach(() => leaveGuard.untrack(KEY));

describe('leaveGuard.amend', () => {
  it('reprend un champ relu sans marquer le formulaire modifié', () => {
    const data = { name: 'Menu', count: 1, note: null };
    leaveGuard.track(KEY, () => data);

    leaveGuard.amend(KEY, (row) => (row.count = 2));

    expect(data.count).toBe(2);
    expect(leaveGuard.isDirty(KEY)).toBe(false);
  });

  it('garde les modifications en cours', () => {
    const data = { name: 'Menu', count: 1 };
    leaveGuard.track(KEY, () => data);
    data.name = 'Modifié';

    leaveGuard.amend(KEY, (row) => (row.count = 2));

    expect(leaveGuard.isDirty(KEY)).toBe(true);
    data.name = 'Menu';
    expect(leaveGuard.isDirty(KEY)).toBe(false);
  });

  it('laisse modifié un formulaire suivi comme non sauvegardé', () => {
    const data = { count: 1 };
    leaveGuard.track(KEY, () => data, true);
    leaveGuard.amend(KEY, (row) => (row.count = 2));
    expect(data.count).toBe(2);
    expect(leaveGuard.isDirty(KEY)).toBe(true);
  });
});
