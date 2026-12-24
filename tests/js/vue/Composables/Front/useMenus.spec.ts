import { describe, expect, it } from 'vitest';
import { menuElementLayoutOf } from '@/vue/Composables/Front/useMenus';
import type { Menu, MenuElement, MenuElementLayout, MenuType } from '@/ts/Front/Api/Menu.type';

const element = (layout: MenuElementLayout | null): MenuElement => ({
  id: 1,
  label: 'Blog',
  target: '_self',
  url: null,
  pageSlug: 'blog',
  pageCategory: 'page',
  position: 1,
  layout,
  children: [],
});

const menu = (type: MenuType): Menu => ({ '@id': '', '@type': 'Menu', id: 1, type, position: 'header', elements: [] });

describe('menuElementLayoutOf', () => {
  it('prend la disposition de l’élément, celle du menu sans elle', () => {
    expect(
      menuElementLayoutOf(menu('header_menu_deroulant'), element('header_menu_deroulant_big_menu_3_colonnes'))
    ).toEqual({ kind: 'mega', columns: 3, align: 'left' });
    expect(menuElementLayoutOf(menu('header_menu_deroulant_big_menu_2_colonnes'), element(null))).toEqual({
      kind: 'mega',
      columns: 2,
      align: 'left',
    });
    expect(menuElementLayoutOf(menu('header_menu_deroulant_big_menu'), element('header_menu_deroulant')).kind).toBe(
      'dropdown'
    );
  });

  it('ignore la disposition de l’élément dans un menu en panneau latéral', () => {
    expect(
      menuElementLayoutOf(menu('header_side_bar'), element('header_menu_deroulant_big_menu_4_colonnes')).kind
    ).toBe('sidebar');
  });
});
