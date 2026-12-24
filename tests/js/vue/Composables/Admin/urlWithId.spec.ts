import { describe, expect, it } from 'vitest';
import { urlWithId } from '@/vue/Composables/Admin/urlWithId';

describe('urlWithId', () => {
  it("remplace l'identifiant 0 de fin", () => {
    expect(urlWithId('/admin/fr/user/switch/0', 12)).toBe('/admin/fr/user/switch/12');
  });

  it('ne touche pas un 0 au milieu de l’adresse', () => {
    expect(urlWithId('/admin/0/page/0', '7')).toBe('/admin/0/page/7');
  });

  it('rend null sans adresse ou sans identifiant', () => {
    expect(urlWithId(undefined, 3)).toBeNull();
    expect(urlWithId('', 3)).toBeNull();
    expect(urlWithId('/admin/fr/page/0', undefined)).toBeNull();
    expect(urlWithId('/admin/fr/page/0', null)).toBeNull();
  });
});
