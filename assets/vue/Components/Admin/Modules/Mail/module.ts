/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module Emails : liste et modification des emails envoyés par le site
 */
import { collectionRoute, defineAdminModule, formRoute } from '@/vue/Composables/Admin/defineAdminModule';
import { mailCollection, mailForm } from '@admin/Modules/Mail/screens';

export default defineAdminModule({
  id: 'mail',
  domains: ['mail'],
  routes: [
    collectionRoute('/mails', 'mail_index', mailCollection),
    formRoute('/mails/:id(\\d+)', 'mail_edit', mailForm, ['mail_index']),
  ],
});
