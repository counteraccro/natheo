/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module Pages : liste des pages, création et édition dans un écran spécifique
 */
import { collectionRoute, defineAdminModule } from '@/vue/Composables/Admin/defineAdminModule';
import { pageCollection } from '@admin/Modules/Page/screens';

const editor = () => import('@admin/Modules/Page/PageEditor.vue');

export default defineAdminModule({
  id: 'page',
  domains: ['page'],
  badges: ['/admin/pages'],
  routes: [
    collectionRoute('/pages', 'page_index', pageCollection),
    {
      path: '/pages/new',
      name: 'page_new',
      component: editor,
      props: { id: null },
      meta: { breadcrumb: ['page_index', 'page_new'], screenGroup: 'page_index', operation: 'admin_page_post' },
    },
    {
      path: '/pages/:id(\\d+)',
      name: 'page_edit',
      component: editor,
      props: (route) => ({ id: Number(route.params.id) }),
      meta: { breadcrumb: ['page_index'], screenGroup: 'page_index', operation: 'admin_page_get' },
    },
  ],
});
