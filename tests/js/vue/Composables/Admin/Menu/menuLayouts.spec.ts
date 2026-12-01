import { describe, expect, it } from 'vitest';
import { MENU_POSITIONS, menuPosition, menuTypeFor, menuTypeLabel } from '@/vue/Composables/Admin/Menu/menuLayouts';

describe('menuLayouts', () => {
  it('garde le type au changement de position quand il y existe, le premier type sinon', () => {
    expect(menuTypeFor('right', 'left_right_side_bar_accordeon')).toBe('left_right_side_bar_accordeon');
    expect(menuTypeFor('footer', 'left_right_side_bar_accordeon')).toBe('footer_colonnes');
    expect(menuTypeFor('header', '')).toBe('header_menu_deroulant');
  });

  it('lit la position et le libellé d’un slug, avec une valeur de repli', () => {
    expect(menuPosition('left').label).toBe('menu.position.left');
    expect(menuPosition('inconnue').value).toBe('header');
    expect(menuTypeLabel('footer_1_row_center')).toBe('menu.type.footer_1_row_center');
    expect(menuTypeLabel('inconnu')).toBe('inconnu');
  });

  it('écrit les positions et leurs types, comparés à MenuPosition::getTypes() par PHPUnit', async () => {
    const layouts = Object.fromEntries(
      MENU_POSITIONS.map((position) => [position.value, position.types.map((type) => type.value)])
    );
    await expect(JSON.stringify(layouts, null, 2) + '\n').toMatchFileSnapshot('../../../../fixtures/menu/layouts.json');
  });
});
