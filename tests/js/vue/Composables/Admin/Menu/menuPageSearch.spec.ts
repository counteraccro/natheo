import { describe, expect, it } from 'vitest';
import { pageOption } from '@/vue/Composables/Admin/Menu/menuPageSearch';
import type { AdminPage } from '@/ts/Admin/Api/AdminPage.type';

const t = (key: string): string => key;

const page = (id: number): AdminPage => ({
  id,
  title: `P${id}`,
  status: 'publish',
  disabled: false,
  validationStatus: 'none',
  category: 'page',
  translations: [{ locale: 'fr', title: `P${id}`, slug: `p${id}` }],
  menus: [],
  landingPage: false,
  hasDraft: false,
  tags: [],
  author: null,
  readCount: 0,
  commentCount: 0,
  validation: null,
  createdAt: null,
  updatedAt: null,
  permissions: { edit: true, disable: true, delete: true },
  menuLock: null,
});

describe('pageOption', () => {
  it('donne le titre, l’adresse dans la langue et le statut', () => {
    expect(pageOption(t, 'fr', page(3))).toEqual({
      value: 3,
      label: 'P3',
      description: '/fr/page/p3',
      badge: { label: 'menu.page_status.publish', tone: 'success' },
    });
  });
});
