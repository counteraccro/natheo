/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module Utilisateurs : liste, création et édition des comptes du back-office
 */
import { collectionRoute, defineAdminModule, formRoute } from '@/vue/Composables/Admin/defineAdminModule';
import { userCollection, userForm } from '@admin/Modules/User/screens';

export default defineAdminModule({
  id: 'user',
  domains: ['user'],
  routes: [
    collectionRoute('/users', 'user_index', userCollection),
    formRoute('/users/new', 'user_new', userForm),
    formRoute('/users/:id(\\d+)', 'user_edit', userForm, ['user_index']),
  ],
});
