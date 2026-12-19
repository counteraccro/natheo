/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module Options système : réglages du site public et du back-office, rangés par catégorie
 */
import { defineAdminModule } from '@/vue/Composables/Admin/defineAdminModule';

export default defineAdminModule({
  id: 'option_system',
  domains: ['option_system'],
  routes: [
    {
      path: '/system-options',
      name: 'system_options',
      component: () => import('@admin/Modules/SystemOption/SystemOptionScreen.vue'),
      meta: { operation: 'admin_system_option_get_collection', bench: true },
    },
  ],
});
