/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module Informations : versions et réglages du serveur qui fait tourner le site
 */
import { defineAdminModule } from '@/vue/Composables/Admin/defineAdminModule';

export default defineAdminModule({
  id: 'info',
  domains: ['info'],
  routes: [
    {
      path: '/system_information',
      name: 'system_information',
      component: () => import('@admin/Modules/Info/InfoScreen.vue'),
      meta: { breadcrumb: ['system_information'], operation: 'admin_system_information_get' },
    },
  ],
});
