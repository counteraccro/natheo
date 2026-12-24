/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module Traductions : textes de l'interface par domaine, modifiés sans toucher aux fichiers livrés
 */
import { defineAdminModule } from '@/vue/Composables/Admin/defineAdminModule';

export default defineAdminModule({
  id: 'translation',
  domains: ['translation'],
  routes: [
    {
      path: '/translations',
      name: 'translation_index',
      component: () => import('@admin/Modules/Translation/TranslationDomainsScreen.vue'),
      meta: { operation: 'admin_translation_domain_get_collection', bench: true },
    },
    {
      path: '/translations/:domain([a-z0-9_]+)',
      name: 'translation_edit',
      component: () => import('@admin/Modules/Translation/TranslationEditScreen.vue'),
      meta: { breadcrumb: ['translation_index'], operation: 'admin_translation_set_get', bench: true },
    },
  ],
});
