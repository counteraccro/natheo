import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import AdminUserMenu from '@/vue/Components/Admin/Layout/AdminUserMenu.vue';
import { ADMIN_CONTEXT, createAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { bootstrap } from '@tests/vue/Composables/Admin/support';

const mountMenu = (url: string) =>
  mount(AdminUserMenu, {
    global: {
      provide: {
        [ADMIN_CONTEXT as symbol]: createAdminContext(
          bootstrap({
            site: { name: 'Nathéo', version: '2.1.0-dev', url, theme: null },
            messages: {
              admin_app: {
                'admin_app.user_menu.my_account': 'Mon compte',
                'admin_app.user_menu.my_options': 'Mes options',
                'admin_app.user_menu.view_site': 'Voir le site',
                'admin_app.user_menu.new_tab': '(nouvel onglet)',
                'admin_app.user_menu.logout': 'Déconnexion',
              },
            },
          })
        ),
      },
    },
  });

describe('AdminUserMenu', () => {
  it('ouvre le site public dans un nouvel onglet, entre Mes options et Déconnexion', () => {
    const wrapper = mountMenu('https://www.example.org');
    const links = wrapper.findAll('a');
    expect(links.map((link) => link.text())).toEqual([
      'Mon compte',
      'Mes options',
      'Voir le site (nouvel onglet)',
      'Déconnexion',
    ]);
    const site = links[2];
    expect(site.attributes('href')).toBe('https://www.example.org');
    expect(site.attributes('target')).toBe('_blank');
    expect(site.attributes('rel')).toBe('noopener');
    expect(site.get('.sr-only').text()).toBe('(nouvel onglet)');
    expect(links[3].attributes('target')).toBeUndefined();
  });
});
