/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module Logs : fichiers de log de l'application et journal des actions du back-office
 */
import { collectionRoute, defineAdminModule, formRoute } from '@/vue/Composables/Admin/defineAdminModule';
import { actionLogCollection, actionLogView } from '@admin/Modules/Log/screens';

export default defineAdminModule({
  id: 'log',
  domains: ['log'],
  routes: [
    {
      path: '/logs',
      name: 'log_index',
      component: () => import('@admin/Modules/Log/LogFilesScreen.vue'),
      meta: { operation: 'admin_log_file_get_collection', bench: true },
    },
    collectionRoute('/logs/actions', 'log_actions', actionLogCollection),
    formRoute('/logs/actions/:id(\\d+)', 'log_action_view', actionLogView, ['log_actions']),
  ],
});
