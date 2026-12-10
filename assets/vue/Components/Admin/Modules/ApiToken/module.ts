/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module Tokens d'API : tokens publics et du back-office, création, régénération de la valeur
 */
import { collectionRoute, defineAdminModule, formRoute } from '@/vue/Composables/Admin/defineAdminModule';
import { apiTokenCollection, apiTokenForm } from '@admin/Modules/ApiToken/screens';

export default defineAdminModule({
  id: 'api_token',
  domains: ['api_token'],
  routes: [
    collectionRoute('/api-tokens', 'api_token_index', apiTokenCollection),
    formRoute('/api-tokens/new', 'api_token_new', apiTokenForm),
    formRoute('/api-tokens/:id(\\d+)', 'api_token_edit', apiTokenForm, ['api_token_index']),
  ],
});
