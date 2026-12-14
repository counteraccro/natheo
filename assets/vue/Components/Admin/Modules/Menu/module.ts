/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Module Menus : liste, création et édition des menus du site
 */
import { collectionRoute, defineAdminModule, formRoute } from '@/vue/Composables/Admin/defineAdminModule';
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import { menuCollection, menuForm } from '@admin/Modules/Menu/screens';

export default defineAdminModule({
  id: 'menu',
  domains: ['menu'],
  changes: {
    'translations.label': t('menu.line.label'),
    'translations.url': t('menu.line.url'),
    link: t('menu.line.destination'),
    page: t('menu.line.page'),
    target: t('menu.line.blank'),
    layout: t('menu.line.layout'),
  },
  routes: [
    collectionRoute('/menus', 'menu_index', menuCollection),
    formRoute('/menus/new', 'menu_new', menuForm),
    formRoute('/menus/:id(\\d+)', 'menu_edit', menuForm, ['menu_index']),
  ],
});
