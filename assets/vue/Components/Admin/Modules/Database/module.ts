/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module Base de données : tables de la base et sauvegardes SQL
 */
import { defineAdminModule } from '@/vue/Composables/Admin/defineAdminModule';

const screen = () => import('@admin/Modules/Database/DatabaseScreen.vue');

export default defineAdminModule({
  id: 'database_manager',
  domains: ['database_manager'],
  routes: [
    {
      path: '/database_manager',
      name: 'database_manager_index',
      component: screen,
      props: { tab: 'tables' },
      meta: { breadcrumb: ['database_manager_index'], operation: 'admin_database_table_get_collection', bench: true },
    },
    {
      path: '/database_manager/backups',
      name: 'database_manager_backups',
      component: screen,
      props: { tab: 'backups' },
      meta: {
        breadcrumb: ['database_manager_index'],
        operation: 'admin_database_backup_get_collection',
        bench: true,
      },
    },
  ],
});
