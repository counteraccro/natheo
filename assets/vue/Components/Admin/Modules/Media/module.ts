/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Module Médiathèque : dossiers, médias, envoi, corbeille ; le média ouvert est gardé dans l'adresse
 */
import { defineAdminModule } from '@/vue/Composables/Admin/defineAdminModule';
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';

export default defineAdminModule({
  id: 'media',
  domains: ['media'],
  changes: {
    'translations.title': t('media.detail.title'),
    'translations.alt': t('media.detail.alt'),
    folderPath: t('media.detail.folder'),
    name: t('media.list.name'),
    trashed: t('media.explorer.trash_title'),
  },
  routes: [
    {
      path: '/media',
      name: 'media',
      component: () => import('@admin/Modules/Media/MediaExplorer.vue'),
      meta: { operation: 'admin_media_get_collection' },
    },
  ],
});
