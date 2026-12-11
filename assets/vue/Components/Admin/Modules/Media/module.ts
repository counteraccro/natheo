/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module Médiathèque : dossiers, médias, envoi, corbeille ; le média ouvert est gardé dans l'adresse
 */
import { defineAdminModule } from '@/vue/Composables/Admin/defineAdminModule';

export default defineAdminModule({
  id: 'media',
  domains: ['media'],
  routes: [
    {
      path: '/media',
      name: 'media',
      component: () => import('@admin/Modules/Media/MediaExplorer.vue'),
      meta: { operation: 'admin_media_get_collection' },
    },
  ],
});
