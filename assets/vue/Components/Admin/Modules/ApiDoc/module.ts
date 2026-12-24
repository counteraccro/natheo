/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module Documentation API : Swagger UI sur la spécification complète de l'API v2
 */
import { defineAdminModule } from '@/vue/Composables/Admin/defineAdminModule';

export default defineAdminModule({
  id: 'api_doc',
  domains: ['api_doc'],
  routes: [
    {
      path: '/api_documentation',
      name: 'api_documentation',
      component: () => import('@admin/Modules/ApiDoc/ApiDocScreen.vue'),
      meta: { breadcrumb: ['api_documentation'], operation: 'admin_api_documentation_get' },
    },
  ],
});
