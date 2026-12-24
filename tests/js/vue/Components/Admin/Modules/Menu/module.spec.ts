import { describe, expect, it } from 'vitest';
import menuModule from '@admin/Modules/Menu/module';
import { menuCollection, menuForm } from '@admin/Modules/Menu/screens';
import { MENU_POSITIONS } from '@/vue/Composables/Admin/Menu/menuLayouts';
import type { AdminMenu } from '@/ts/Admin/Api/AdminMenu.type';
import type { CollectionRowPatchAction } from '@/ts/Admin/Screen/CollectionScreen.type';

const catalogues = import.meta.glob<string>('/translations/menu+intl-icu.*.yaml', {
  eager: true,
  query: '?raw',
  import: 'default',
});

/** Clés du catalogue, une par ligne « clé: valeur » */
const catalogue = (locale: string): Set<string> =>
  new Set(catalogues[`/translations/menu+intl-icu.${locale}.yaml`].split('\n').map((line) => line.split(':')[0]));

const menu = (values: Partial<AdminMenu> = {}): AdminMenu => ({
  id: 1,
  name: 'Navigation',
  position: 'header',
  type: 'header_menu_deroulant',
  defaultMenu: false,
  disabled: false,
  elementCount: 4,
  pageCount: 0,
  author: null,
  createdAt: null,
  updatedAt: null,
  permissions: { edit: true, disable: true, delete: true },
  ...values,
});

const setDefault = menuCollection.actions!.find(
  (action): action is CollectionRowPatchAction<AdminMenu> => action.type === 'patch' && action.id === 'default'
)!;

/** Clés de traduction des descriptions */
function keysOf(): string[] {
  const keys = [
    menuCollection.title,
    menuCollection.description!,
    ...menuCollection.columns.map((column) => column.label),
    ...Object.values(menuCollection.messages),
    menuCollection.create!.label,
    setDefault.label,
    setDefault.confirm!,
    setDefault.success,
    ...MENU_POSITIONS.flatMap((position) => [position.label, ...position.types.map((type) => type.label)]),
    ...Object.values(menuForm.title),
    ...Object.values(menuForm.description!),
    ...Object.values(menuForm.messages),
    ...(menuForm.meta ?? []).map((meta) => (typeof meta === 'object' ? meta.label : '')),
  ];
  (menuCollection.filters ?? []).forEach((filter) => {
    if (typeof filter === 'object' && filter.type === 'select') keys.push(filter.label, filter.allLabel);
  });
  menuForm.sections.forEach((section) => {
    keys.push(section.title);
    if (section.description) keys.push(section.description);
    section.fields.forEach((field) => {
      if (field.label) keys.push(field.label);
      if (field.help) keys.push(field.help);
    });
  });
  return keys.filter((key) => key !== '');
}

describe('module Menus', () => {
  it('déclare la liste, la création et l’édition', () => {
    expect(menuModule.id).toBe('menu');
    expect(menuModule.domains).toEqual(['menu']);
    expect(menuModule.routes.map((route) => [route.name, route.path])).toEqual([
      ['menu_index', '/menus'],
      ['menu_new', '/menus/new'],
      ['menu_edit', '/menus/:id(\\d+)'],
    ]);
  });

  it.each(['fr', 'en', 'es'])('traduit chaque clé des écrans en %s', (locale) => {
    const messages = catalogue(locale);
    expect(keysOf().filter((key) => !messages.has(key))).toEqual([]);
  });

  it('définit par défaut un menu actif qui ne l’est pas, et annonce l’ancien menu par défaut de sa position', () => {
    expect(setDefault.payload).toEqual({ defaultMenu: true });
    expect(setDefault.eligible!(menu())).toBe(true);
    expect(setDefault.eligible!(menu({ defaultMenu: true }))).toBe(false);
    expect(setDefault.eligible!(menu({ disabled: true }))).toBe(false);
    const rows = [
      menu({ id: 2, defaultMenu: true }),
      menu({ id: 3, defaultMenu: true, position: 'footer' }),
      menu({ id: 4 }),
    ];
    expect(setDefault.related!(menu(), rows)).toEqual([2]);
  });

  it('protège le menu par défaut de la désactivation et de la suppression, et le menu affiché par une page', () => {
    expect(menuCollection.disableable!(menu({ defaultMenu: true }))).toBe(false);
    expect(menuCollection.disableable!(menu())).toBe(true);
    expect(menuCollection.deletable!(menu({ defaultMenu: true }))).toBe(false);
    expect(menuCollection.deletable!(menu({ pageCount: 2 }))).toBe(false);
    expect(menuCollection.deletable!(menu())).toBe(true);
  });

  it('envoie la position et le type choisis dans les vignettes', () => {
    const layout = menuForm.sections[0].fields.find((field) => field.name === 'layout');
    expect(layout).toMatchObject({ type: 'component', submit: true, names: ['position', 'type'] });
    expect(menuForm.initial({})).toMatchObject({ position: 'header', type: 'header_menu_deroulant' });
  });
});
