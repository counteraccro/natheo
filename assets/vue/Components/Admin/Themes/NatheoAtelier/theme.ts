/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Thème Natheo-Atelier : navigation en haut, palette de commandes, liste et élément côte à côte
 */
import { defineAdminTheme } from '@/vue/Composables/Admin/defineAdminTheme';
import NatheoAtelierLayout from '@admin/Themes/NatheoAtelier/NatheoAtelierLayout.vue';
import '@admin/Themes/NatheoAtelier/atelier.css';

export default defineAdminTheme({
  id: 'natheo_atelier',
  layout: NatheoAtelierLayout,
  notFound: () => import('@admin/Layout/AdminNotFound.vue'),
  screens: {
    collection: () => import('@admin/Themes/NatheoAtelier/Screens/CollectionScreen.vue'),
    form: () => import('@admin/Themes/NatheoAtelier/Screens/FormScreen.vue'),
    dashboard: () => import('@admin/Themes/NatheoAtelier/Screens/DashboardScreen.vue'),
    dashboardBlock: () => import('@admin/Themes/NatheoAtelier/Screens/DashboardBlockFrame.vue'),
  },
  pages: {
    search: () => import('@admin/Themes/NatheoAtelier/Pages/SearchScreen.vue'),
    notifications: () => import('@admin/Themes/NatheoAtelier/Pages/NotificationScreen.vue'),
  },
});
