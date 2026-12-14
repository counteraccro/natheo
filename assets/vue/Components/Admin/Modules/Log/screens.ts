/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écrans du journal des actions : liste filtrée et consultation d'une action
 */
import {
  defineCollectionScreen,
  defineFormScreen,
  translationKey as t,
} from '@/vue/Composables/Admin/Screen/defineScreen';
import type { AdminActionLog } from '@/ts/Admin/Api/AdminActionLog.type';

const RESOURCE = '/admin/action_logs';

export const actionLogCollection = defineCollectionScreen<AdminActionLog>({
  resource: RESOURCE,
  title: t('log.actions.title'),
  description: t('log.actions.description'),
  icon: 'history',
  read: { operation: 'admin_action_log_get_collection' },
  header: () => import('@admin/Modules/Log/ActionLogFilters.vue'),
  columns: [
    { key: 'createdAt', label: t('log.actions.column_date'), type: 'date' },
    {
      key: 'user',
      label: t('log.actions.column_user'),
      component: () => import('@admin/Modules/Log/ActionLogUserCell.vue'),
    },
    {
      key: 'action',
      label: t('log.actions.column_action'),
      component: () => import('@admin/Modules/Log/ActionLogActionCell.vue'),
    },
    {
      key: 'label',
      label: t('log.actions.column_item'),
      component: () => import('@admin/Modules/Log/ActionLogItemCell.vue'),
    },
    {
      key: 'module',
      label: t('log.actions.column_module'),
      hideBelow: 'md',
      component: () => import('@admin/Modules/Log/ActionLogModuleCell.vue'),
    },
    { key: 'ip', label: t('log.actions.column_ip'), hideBelow: 'lg' },
  ],
  filters: [
    { type: 'query', param: 'user' },
    { type: 'query', param: 'module' },
    { type: 'query', param: 'action' },
    { type: 'query', param: 'from' },
    { type: 'query', param: 'to' },
    { type: 'query', param: 'resource' },
    { type: 'query', param: 'resourceId' },
  ],
  actions: [{ type: 'view', route: 'log_action_view', operation: 'admin_action_log_get' }],
  rowLabel: (log) => log.label || log.resource,
  messages: {},
});

export const actionLogView = defineFormScreen<AdminActionLog>({
  resource: RESOURCE,
  title: { create: t('log.detail.title'), edit: t('log.detail.title'), view: t('log.detail.title') },
  description: {
    create: t('log.detail.description'),
    edit: t('log.detail.description'),
    view: t('log.detail.description'),
  },
  icon: 'history',
  back: 'log_actions',
  leaveKey: 'log',
  initial: () => ({}),
  sections: [
    {
      title: t('log.detail.section'),
      description: t('log.detail.section_description'),
      kind: 'info',
      fields: [
        {
          type: 'component',
          name: 'detail',
          component: () => import('@admin/Modules/Log/ActionLogDetail.vue'),
        },
      ],
    },
  ],
  read: { operation: 'admin_action_log_get' },
  messages: {},
  rowLabel: (log) => log.label || log.resource,
});
