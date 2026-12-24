/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module Options avancées : environnement de l'application et remises à zéro du site
 */
import { defineAdminModule } from '@/vue/Composables/Admin/defineAdminModule';

export default defineAdminModule({
  id: 'advanced_option',
  domains: ['advanced_options'],
  routes: [
    {
      path: '/advanced_options',
      name: 'advanced_options',
      component: () => import('@admin/Modules/AdvancedOption/AdvancedOptionsScreen.vue'),
      meta: { breadcrumb: ['advanced_options'], operation: 'admin_advanced_options_get' },
    },
  ],
});
