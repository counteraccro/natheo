/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écrans du module Tokens d'API : liste par type et formulaire
 */
import {
  defineCollectionScreen,
  defineFormScreen,
  translationKey as t,
} from '@/vue/Composables/Admin/Screen/defineScreen';
import { pendingSecret } from '@admin/Modules/ApiToken/apiTokenSecret';
import { scopeOf } from '@admin/Modules/ApiToken/apiTokenTypes';
import type { AdminApiToken } from '@/ts/Admin/Api/AdminApiToken.type';

const RESOURCE = '/admin/api_tokens';

/** Date du jour AAAA-MM-JJ, première date d'expiration permise */
const today = (): string => {
  const now = new Date();
  return [now.getFullYear(), now.getMonth() + 1, now.getDate()].map((part) => String(part).padStart(2, '0')).join('-');
};

export const apiTokenCollection = defineCollectionScreen<AdminApiToken>({
  resource: RESOURCE,
  title: t('api_token.collection.title'),
  description: t('api_token.collection.description'),
  icon: 'key',
  read: { operation: 'admin_api_token_get_collection' },
  header: () => import('@admin/Modules/ApiToken/ApiTokenScopeHeader.vue'),
  columns: [
    { key: 'name', label: t('api_token.collection.column_name'), sortable: true },
    { key: 'comment', label: t('api_token.collection.column_comment'), hideBelow: 'lg' },
    {
      key: 'role',
      label: t('api_token.collection.column_role'),
      component: () => import('@admin/Modules/ApiToken/ApiTokenRoleCell.vue'),
    },
    {
      key: 'disabled',
      label: t('api_token.collection.column_status'),
      component: () => import('@admin/Modules/ApiToken/ApiTokenStatusBadge.vue'),
    },
    {
      key: 'expiresAt',
      label: t('api_token.collection.column_expires_at'),
      sortable: true,
      type: 'date',
      hideBelow: 'md',
    },
    {
      key: 'lastUsedAt',
      label: t('api_token.collection.column_last_used_at'),
      sortable: true,
      type: 'date',
      hideBelow: 'lg',
    },
    {
      key: 'createdAt',
      label: t('api_token.collection.column_created_at'),
      sortable: true,
      type: 'date',
      hideBelow: 'lg',
    },
  ],
  filters: ['status', { type: 'query', param: 'scope' }],
  create: { route: 'api_token_new', label: t('api_token.collection.button_new'), operation: 'admin_api_token_post' },
  actions: [
    { type: 'edit', route: 'api_token_edit', operation: 'admin_api_token_patch' },
    { type: 'toggle', operation: 'admin_api_token_patch' },
    { type: 'delete', operation: 'admin_api_token_delete' },
  ],
  bulkActions: [
    { type: 'disable', operation: 'admin_api_token_patch' },
    { type: 'enable', operation: 'admin_api_token_patch' },
  ],
  rowLabel: (token) => token.name,
  messages: {
    confirmDisable: t('api_token.dialog.confirm_disable'),
    confirmDelete: t('api_token.dialog.confirm_delete'),
    deleteDetail: t('api_token.dialog.delete_detail'),
    disabled: t('api_token.notify.disabled'),
    enabled: t('api_token.notify.enabled'),
    deleted: t('api_token.notify.deleted'),
  },
});

export const apiTokenForm = defineFormScreen<AdminApiToken>({
  resource: RESOURCE,
  title: {
    create: t('api_token.editor.title_new'),
    edit: t('api_token.editor.title_edit'),
    view: t('api_token.editor.title_view'),
  },
  description: { create: t('api_token.editor.description_new'), edit: t('api_token.editor.description_edit') },
  icon: 'key',
  back: 'api_token_index',
  editRoute: 'api_token_edit',
  leaveKey: 'api_token',
  // Le type est celui de la liste d'où vient la création
  initial: (query) => ({
    name: '',
    comment: '',
    scope: scopeOf(query.scope) ?? 'public',
    role: 'read',
    expiresAt: '',
  }),
  sections: [
    {
      title: t('api_token.editor.section_token'),
      description: t('api_token.editor.section_token_description'),
      kind: 'label',
      fields: [
        {
          type: 'text',
          name: 'name',
          label: t('api_token.editor.name'),
          help: t('api_token.editor.name_help'),
          maxlength: 255,
        },
        { type: 'textarea', name: 'comment', label: t('api_token.editor.comment') },
        {
          type: 'component',
          name: 'scope',
          submit: true,
          visibleWhen: (data) => !data.id,
          component: () => import('@admin/Modules/ApiToken/ApiTokenScopeField.vue'),
        },
        {
          type: 'component',
          name: 'role',
          submit: true,
          visibleWhen: (data) => data.scope === 'public',
          component: () => import('@admin/Modules/ApiToken/ApiTokenRoleField.vue'),
        },
        {
          type: 'date',
          name: 'expiresAt',
          label: t('api_token.editor.expires_at'),
          help: t('api_token.editor.expires_at_help'),
          min: today,
        },
      ],
    },
    {
      title: t('api_token.editor.section_status'),
      description: t('api_token.editor.section_status_description'),
      kind: 'status',
      on: 'edit',
      fields: [
        {
          type: 'switch',
          name: 'disabled',
          label: t('api_token.editor.disabled'),
          help: t('api_token.editor.disabled_help'),
        },
      ],
    },
    {
      title: t('api_token.editor.section_value'),
      description: t('api_token.editor.section_value_description'),
      kind: 'info',
      on: 'edit',
      fields: [
        {
          type: 'component',
          name: 'value',
          component: () => import('@admin/Modules/ApiToken/ApiTokenValueSection.vue'),
        },
      ],
    },
  ],
  meta: [
    'createdAt',
    'updatedAt',
    {
      name: 'lastUsedAt',
      label: t('api_token.editor.meta_last_used_at'),
      value: (token) => token.lastUsedAt,
      date: true,
      empty: t('api_token.editor.meta_never'),
    },
  ],
  read: { operation: 'admin_api_token_get' },
  create: { operation: 'admin_api_token_post' },
  update: { operation: 'admin_api_token_patch' },
  delete: { operation: 'admin_api_token_delete' },
  afterCreate: (token) => {
    if (token.token) pendingSecret.value = { id: token.id, token: token.token };
  },
  messages: {
    created: t('api_token.notify.created'),
    saved: t('api_token.notify.saved'),
    confirmDelete: t('api_token.dialog.confirm_delete'),
    deleteDetail: t('api_token.dialog.delete_detail'),
    deleted: t('api_token.notify.deleted'),
  },
  rowLabel: (token) => token.name,
});
