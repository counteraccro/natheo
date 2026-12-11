/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module Mon compte : profil, avatar, mot de passe et fermeture du compte, options de l'utilisateur
 */
import { defineAdminModule } from '@/vue/Composables/Admin/defineAdminModule';

export default defineAdminModule({
  id: 'my_account',
  domains: ['user'],
  routes: [
    {
      path: '/account',
      name: 'account_index',
      component: () => import('@admin/Modules/MyAccount/AccountScreen.vue'),
      meta: { operation: 'admin_account_get', bench: true },
    },
    {
      path: '/account/options',
      name: 'account_options',
      component: () => import('@admin/Modules/MyAccount/AccountOptionsScreen.vue'),
      meta: { operation: 'admin_user_option_get_collection', bench: true, breadcrumb: ['account_index'] },
    },
  ],
});
