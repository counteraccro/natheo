/**
 * @author Gourdon Aymeric
 * @version 1.2
 * Module Pages : liste des pages, création et édition dans un écran spécifique, blocs du tableau de bord
 */
import { collectionRoute, defineAdminModule } from '@/vue/Composables/Admin/defineAdminModule';
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import { pageCollection } from '@admin/Modules/Page/screens';

const editor = () => import('@admin/Modules/Page/PageEditor.vue');

export default defineAdminModule({
  id: 'page',
  domains: ['page'],
  badges: ['/admin/pages'],
  changes: {
    'translations.title': t('page.info.title'),
    'translations.slug': t('page.info.slug'),
    'translations.metas': t('page.tabs.seo'),
    category: t('page.info.category'),
    headerImage: t('page.info.header_image'),
    render: t('page.content.layout'),
    blocks: t('page.tabs.content'),
    tags: t('page.tabs.tags'),
    menus: t('page.tabs.menus'),
    comments: t('page.tabs.comments'),
  },
  dashboard: [
    {
      id: 'page_pending',
      component: () => import('@admin/Modules/Page/Dashboard/PagePendingBlock.vue'),
      operation: 'admin_page_get_collection',
      visible: ({ bootstrap, can }) => bootstrap.options.pageValidation && can.hasRole('ROLE_ADMIN'),
      position: 30,
      size: 'half',
    },
    {
      id: 'page_most_read',
      component: () => import('@admin/Modules/Page/Dashboard/PageMostReadBlock.vue'),
      operation: 'admin_page_get_collection',
      position: 50,
      size: 'half',
    },
    {
      id: 'page_last',
      component: () => import('@admin/Modules/Page/Dashboard/PageLastBlock.vue'),
      operation: 'admin_page_get_collection',
      position: 60,
      size: 'half',
    },
  ],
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
