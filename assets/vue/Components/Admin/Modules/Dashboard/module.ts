/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module Tableau de bord : écran des blocs des modules, blocs de l'aide à la configuration et des statistiques
 */
import { defineAdminModule } from '@/vue/Composables/Admin/defineAdminModule';

export default defineAdminModule({
  id: 'dashboard',
  domains: ['dashboard'],
  routes: [
    {
      path: '/dashboard',
      name: 'dashboard_index',
      component: () => import('@admin/Modules/Dashboard/DashboardHome.vue'),
      meta: { breadcrumb: ['dashboard_index'] },
    },
  ],
  dashboard: [
    {
      id: 'setup_guide',
      component: () => import('@admin/Modules/Dashboard/SetupGuideBlock.vue'),
      operation: 'admin_setup_guide_get',
      visible: ({ menu }) => menu.isModuleVisible('option_system') && menu.isModuleVisible('api_token'),
      position: 10,
      size: 'full',
    },
    {
      id: 'site_statistics',
      component: () => import('@admin/Modules/Dashboard/SiteStatisticsBlock.vue'),
      operation: 'admin_site_statistic_get_collection',
      position: 20,
      size: 'full',
    },
  ],
});
