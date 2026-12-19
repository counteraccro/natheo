/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Écrans du journal des actions et des tâches en arrière-plan : listes filtrées et consultation
 */
import {
  defineCollectionScreen,
  defineFormScreen,
  translationKey as t,
} from '@/vue/Composables/Admin/Screen/defineScreen';
import { TASK_STATUSES, TASK_TYPES } from '@/vue/Composables/Admin/Log/backgroundTaskFormat';
import type { AdminActionLog } from '@/ts/Admin/Api/AdminActionLog.type';
import type { AdminBackgroundTask } from '@/ts/Admin/Api/AdminBackgroundTask.type';

const RESOURCE = '/admin/action_logs';
const TASKS = '/admin/background_tasks';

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

export const backgroundTaskCollection = defineCollectionScreen<AdminBackgroundTask>({
  resource: TASKS,
  title: t('log.tasks.title'),
  description: t('log.tasks.description'),
  icon: 'list',
  read: { operation: 'admin_background_task_get_collection' },
  columns: [
    { key: 'createdAt', label: t('log.tasks.column_date'), type: 'date' },
    {
      key: 'label',
      label: t('log.tasks.column_task'),
      component: () => import('@admin/Modules/Log/TaskLabelCell.vue'),
    },
    {
      key: 'status',
      label: t('log.tasks.column_status'),
      component: () => import('@admin/Modules/Log/TaskStatusCell.vue'),
    },
    {
      key: 'source',
      label: t('log.tasks.column_source'),
      hideBelow: 'md',
      component: () => import('@admin/Modules/Log/TaskSourceCell.vue'),
    },
    {
      key: 'duration',
      label: t('log.tasks.column_duration'),
      hideBelow: 'lg',
      component: () => import('@admin/Modules/Log/TaskDurationCell.vue'),
    },
  ],
  filters: [
    {
      type: 'select',
      param: 'state',
      label: t('log.tasks.filter_state_label'),
      allLabel: t('log.tasks.filter_state_all'),
      options: TASK_STATUSES.map((status) => ({ value: status.value, label: status.label })),
    },
    {
      type: 'select',
      param: 'type',
      label: t('log.tasks.filter_type_label'),
      allLabel: t('log.tasks.filter_type_all'),
      options: TASK_TYPES,
    },
  ],
  actions: [{ type: 'view', route: 'log_task_view', operation: 'admin_background_task_get' }],
  rowLabel: (task) => task.label,
  messages: {},
});

export const backgroundTaskView = defineFormScreen<AdminBackgroundTask>({
  resource: TASKS,
  title: { create: t('log.task_detail.title'), edit: t('log.task_detail.title'), view: t('log.task_detail.title') },
  description: {
    create: t('log.task_detail.description'),
    edit: t('log.task_detail.description'),
    view: t('log.task_detail.description'),
  },
  icon: 'list',
  back: 'log_tasks',
  leaveKey: 'log',
  initial: () => ({}),
  sections: [
    {
      title: t('log.task_detail.section'),
      description: t('log.task_detail.section_description'),
      kind: 'info',
      fields: [{ type: 'component', name: 'detail', component: () => import('@admin/Modules/Log/TaskDetail.vue') }],
    },
  ],
  read: { operation: 'admin_background_task_get' },
  messages: {},
  rowLabel: (task) => task.label,
});
