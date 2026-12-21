/**
 * @author Gourdon Aymeric
 * @version 1.7
 * Thème Natheo-Atelier : navigation en haut, palette de commandes, liste et élément côte à côte
 */
import { defineAdminTheme } from '@/vue/Composables/Admin/defineAdminTheme';
import NatheoAtelierLayout from '@admin/Themes/NatheoAtelier/NatheoAtelierLayout.vue';
import '@admin/Themes/NatheoAtelier/atelier.css';

const translationScreen = () => import('@admin/Themes/NatheoAtelier/Pages/TranslationScreen.vue');
const databaseScreen = () => import('@admin/Themes/NatheoAtelier/Pages/DatabaseScreen.vue');
const sqlQueryEditor = () => import('@admin/Themes/NatheoAtelier/Pages/SqlQueryEditorScreen.vue');
const pageEditor = () => import('@admin/Themes/NatheoAtelier/Pages/PageEditorScreen.vue');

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
    account_index: () => import('@admin/Themes/NatheoAtelier/Pages/AccountScreen.vue'),
    account_options: () => import('@admin/Themes/NatheoAtelier/Pages/AccountOptionsScreen.vue'),
    system_options: () => import('@admin/Themes/NatheoAtelier/Pages/SystemOptionScreen.vue'),
    translation_index: translationScreen,
    translation_edit: translationScreen,
    log_index: () => import('@admin/Themes/NatheoAtelier/Pages/LogFilesScreen.vue'),
    sql_manager_new: sqlQueryEditor,
    sql_manager_edit: sqlQueryEditor,
    database_manager_index: databaseScreen,
    database_manager_backups: databaseScreen,
    page_new: pageEditor,
    page_edit: pageEditor,
    advanced_options: () => import('@admin/Themes/NatheoAtelier/Pages/AdvancedOptionsScreen.vue'),
  },
});
