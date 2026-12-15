/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module Gestionnaire SQL : requêtes de lecture enregistrées, éditeur et exécution
 */
import { collectionRoute, defineAdminModule } from '@/vue/Composables/Admin/defineAdminModule';
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import { sqlQueryCollection } from '@admin/Modules/SqlManager/screens';

const editor = () => import('@admin/Modules/SqlManager/SqlQueryEditorScreen.vue');

export default defineAdminModule({
  id: 'sql_manager',
  domains: ['sql_manager'],
  changes: {
    name: t('sql_manager.editor.name'),
    query: t('sql_manager.editor.query'),
    disabled: t('sql_manager.editor.disabled'),
  },
  routes: [
    collectionRoute('/sql_manager', 'sql_manager_index', sqlQueryCollection),
    {
      path: '/sql_manager/new',
      name: 'sql_manager_new',
      component: editor,
      props: { id: null },
      meta: {
        breadcrumb: ['sql_manager_new'],
        screenGroup: 'sql_manager_index',
        operation: 'admin_sql_query_execution_post',
      },
    },
    {
      path: '/sql_manager/:id(\\d+)',
      name: 'sql_manager_edit',
      component: editor,
      props: (route) => ({ id: String(route.params.id) }),
      meta: { breadcrumb: ['sql_manager_index'], screenGroup: 'sql_manager_index', operation: 'admin_sql_query_get' },
    },
  ],
});
