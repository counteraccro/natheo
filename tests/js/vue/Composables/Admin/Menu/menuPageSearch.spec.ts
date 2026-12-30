import { describe, expect, it } from 'vitest';
import { pageOption } from '@/vue/Composables/Admin/Menu/menuPageSearch';
import { adminPage } from '@tests/vue/Composables/Admin/Page/support';

const t = (key: string): string => key;

describe('pageOption', () => {
  it('donne le titre, l’adresse dans la langue et le statut', () => {
    expect(pageOption(t, 'fr', adminPage(3))).toEqual({
      value: 3,
      label: 'P3',
      description: '/fr/page/p3',
      badge: { label: 'menu.page_status.publish', tone: 'success' },
    });
  });
});
