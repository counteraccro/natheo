/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module Notifications : fil des notifications de l'utilisateur, ouvert par la cloche de l'en-tête
 */
import { defineAdminModule } from '@/vue/Composables/Admin/defineAdminModule';

export default defineAdminModule({
  id: 'notification',
  domains: ['notification'],
  routes: [
    {
      path: '/notifications',
      name: 'notifications',
      component: () => import('@admin/Modules/Notification/NotificationScreen.vue'),
      meta: { operation: 'admin_notification_get_collection', bench: true },
    },
  ],
});
