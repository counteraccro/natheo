/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Module Logs : fichiers de log, journal des actions et tâches en arrière-plan
 */
import { collectionRoute, defineAdminModule, formRoute } from '@/vue/Composables/Admin/defineAdminModule';
import {
  actionLogCollection,
  actionLogView,
  backgroundTaskCollection,
  backgroundTaskView,
} from '@admin/Modules/Log/screens';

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
    collectionRoute('/logs/tasks', 'log_tasks', backgroundTaskCollection),
    formRoute('/logs/tasks/:id(\\d+)', 'log_task_view', backgroundTaskView, ['log_tasks']),
  ],
});
