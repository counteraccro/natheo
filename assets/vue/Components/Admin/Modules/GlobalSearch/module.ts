/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module Recherche globale : écran des résultats, ouvert par le champ de recherche de l'en-tête
 */
import { defineAdminModule } from '@/vue/Composables/Admin/defineAdminModule';

export default defineAdminModule({
  id: 'global_search',
  domains: ['global_search'],
  routes: [
    {
      path: '/search',
      name: 'search',
      component: () => import('@admin/Modules/GlobalSearch/SearchScreen.vue'),
      meta: { operation: 'admin_search_result_get_collection', bench: true },
    },
  ],
});
