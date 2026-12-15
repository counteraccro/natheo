/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écrans du gestionnaire SQL : liste des requêtes enregistrées
 */
import { defineCollectionScreen, translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import type { AdminSqlQuery } from '@/ts/Admin/Api/AdminSqlQuery.type';

export const sqlQueryCollection = defineCollectionScreen<AdminSqlQuery>({
  resource: '/admin/sql_queries',
  title: t('sql_manager.collection.title'),
  description: t('sql_manager.collection.description'),
  icon: 'code',
  read: { operation: 'admin_sql_query_get_collection' },
  columns: [
    {
      key: 'name',
      label: t('sql_manager.collection.column_name'),
      sortable: true,
      component: () => import('@admin/Modules/SqlManager/SqlQueryNameCell.vue'),
    },
    { key: 'author', label: t('sql_manager.collection.column_author'), type: 'author', hideBelow: 'lg' },
    {
      key: 'updatedAt',
      label: t('sql_manager.collection.column_updated_at'),
      sortable: true,
      type: 'date',
      hideBelow: 'md',
    },
  ],
  filters: ['status', 'author'],
  create: {
    route: 'sql_manager_new',
    label: t('sql_manager.collection.button_new'),
    operation: 'admin_sql_query_execution_post',
  },
  actions: [
    { type: 'edit', route: 'sql_manager_edit', operation: 'admin_sql_query_get' },
    { type: 'toggle', operation: 'admin_sql_query_patch' },
    { type: 'delete', operation: 'admin_sql_query_delete' },
  ],
  bulkActions: [
    { type: 'disable', operation: 'admin_sql_query_patch' },
    { type: 'enable', operation: 'admin_sql_query_patch' },
    { type: 'delete', operation: 'admin_sql_query_delete' },
  ],
  rowLabel: (query) => query.name,
  messages: {
    confirmDisable: t('sql_manager.dialog.confirm_disable'),
    confirmDelete: t('sql_manager.dialog.confirm_delete'),
    deleteDetail: t('sql_manager.dialog.delete_detail'),
    disabled: t('sql_manager.notify.disabled'),
    enabled: t('sql_manager.notify.enabled'),
    deleted: t('sql_manager.notify.deleted'),
  },
});
