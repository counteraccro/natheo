import { describe, expect, it } from 'vitest';
import { adminMenuToApiMenu } from '@/vue/Composables/Admin/Menu/menuPreview';
import type { AdminMenuElementPage, AdminMenuTreeElement } from '@/ts/Admin/Api/AdminMenu.type';
import type { MenuElementLayout } from '@/ts/Front/Api/Menu.type';

const page = (status: AdminMenuElementPage['status'] = 'publish', disabled = false): AdminMenuElementPage => ({
  id: 7,
  title: 'Blog',
  status,
  disabled,
  category: 'page',
  translations: [
    { locale: 'fr', title: 'Blog', slug: 'blog' },
    { locale: 'en', title: 'Blog en', slug: 'blog-en' },
  ],
});

const element = (
  id: number,
  options: Partial<AdminMenuTreeElement> = {},
  layout: MenuElementLayout | null = null
): AdminMenuTreeElement => ({
  '@id': '',
  id,
  position: id,
  disabled: false,
  target: '_self',
  layout,
  link: options.page ? 'page' : 'url',
  label: `E${id}`,
  translations: [
    { locale: 'fr', label: `E${id} fr`, url: options.page === undefined ? null : '/x' },
    { locale: 'en', label: `E${id} en`, url: null },
  ],
  page: null,
  version: null,
  children: [],
  ...options,
});

describe('adminMenuToApiMenu', () => {
  it('convertit l’arbre dans la langue choisie, sans les éléments masqués ni les pages non publiées', () => {
    const tree = [
      element(1, { page: page(), children: [element(4, { disabled: true }), element(5, { page: page('draft') })] }),
      element(2, { page: page('publish', true), children: [element(6)] }),
      element(3, { translations: [{ locale: 'fr', label: 'Site', url: 'https://example.org' }] }),
    ];

    const menu = adminMenuToApiMenu({ id: 4, position: 'header', type: 'header_menu_deroulant', elements: tree }, 'en');

    expect(menu.elements.map((item) => [item.id, item.label, item.pageSlug, item.url])).toEqual([
      [1, 'E1 en', 'blog-en', null],
      [3, 'E3', null, null],
    ]);
    expect(menu.elements[0].children).toEqual([]);
    expect(
      adminMenuToApiMenu({ id: 4, position: 'header', type: 'header_menu_deroulant', elements: tree }, 'fr').elements[1]
        .url
    ).toBe('https://example.org');
  });

  it('applique la mise en page au premier niveau d’un type qui l’admet, celle de la ligne ouverte en priorité', () => {
    const tree = [
      element(1, { children: [element(2, {}, 'header_menu_deroulant')] }, 'header_menu_deroulant_big_menu_3_colonnes'),
      element(3, {}, 'header_menu_deroulant'),
    ];
    const source = { id: 4, position: 'header' as const, type: 'header_menu_deroulant' as const, elements: tree };

    const saved = adminMenuToApiMenu(source, 'fr');
    expect([saved.elements[0].layout, saved.elements[0].children[0].layout, saved.elements[1].layout]).toEqual([
      'header_menu_deroulant_big_menu_3_colonnes',
      null,
      'header_menu_deroulant',
    ]);

    const line = adminMenuToApiMenu({ ...source, line: { id: 1, layout: null } }, 'fr');
    expect(line.elements[0].layout).toBeNull();

    const sidebar = adminMenuToApiMenu({ ...source, type: 'header_side_bar' }, 'fr');
    expect(sidebar.elements[0].layout).toBeNull();
  });
});
