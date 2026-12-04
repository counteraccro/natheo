/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module Menus : liste, création et édition des menus du site
 */
import { collectionRoute, defineAdminModule, formRoute } from '@/vue/Composables/Admin/defineAdminModule';
import { menuCollection, menuForm } from '@admin/Modules/Menu/screens';

export default defineAdminModule({
  id: 'menu',
  domains: ['menu'],
  routes: [
    collectionRoute('/menus', 'menu_index', menuCollection),
    formRoute('/menus/new', 'menu_new', menuForm),
    formRoute('/menus/:id(\\d+)', 'menu_edit', menuForm, ['menu_index']),
  ],
});
