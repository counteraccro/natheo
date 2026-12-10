/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écrans du module Utilisateurs : liste et formulaire
 */
import {
  defineCollectionScreen,
  defineFormScreen,
  translationKey as t,
} from '@/vue/Composables/Admin/Screen/defineScreen';
import { USER_ROLES } from '@admin/Modules/User/userRoles';
import { urlWithId } from '@/vue/Composables/Admin/urlWithId';
import type { AdminUser } from '@/ts/Admin/Api/AdminUser.type';

const RESOURCE = '/admin/users';

export const userCollection = defineCollectionScreen<AdminUser>({
  resource: RESOURCE,
  title: t('user.collection.title'),
  description: t('user.collection.description'),
  icon: 'user',
  read: { operation: 'admin_user_get_collection' },
  columns: [
    {
      key: 'login',
      label: t('user.collection.column_user'),
      sortable: true,
      component: () => import('@admin/Modules/User/UserIdentityCell.vue'),
    },
    { key: 'email', label: t('user.collection.column_email'), sortable: true, hideBelow: 'md' },
    {
      key: 'role',
      label: t('user.collection.column_role'),
      component: () => import('@admin/Modules/User/UserRoleBadge.vue'),
    },
    {
      key: 'disabled',
      label: t('user.collection.column_status'),
      component: () => import('@admin/Modules/User/UserStatusBadge.vue'),
      hideBelow: 'md',
    },
    {
      key: 'lastLoginAt',
      label: t('user.collection.column_last_login'),
      sortable: true,
      type: 'date',
      hideBelow: 'lg',
    },
    { key: 'createdAt', label: t('user.collection.column_created_at'), sortable: true, type: 'date', hideBelow: 'lg' },
  ],
  filters: [
    'status',
    {
      type: 'select',
      param: 'role',
      label: t('user.collection.filter_role'),
      allLabel: t('user.collection.filter_role_all'),
      options: USER_ROLES.map((role) => ({ value: role.value, label: role.label })),
    },
  ],
  create: { route: 'user_new', label: t('user.collection.button_new'), operation: 'admin_user_post' },
  actions: [
    { type: 'edit', route: 'user_edit', operation: 'admin_user_patch' },
    {
      type: 'link',
      id: 'impersonate',
      label: t('user.collection.action_impersonate'),
      icon: 'login',
      href: (user, urls) => urlWithId(urls.impersonate, user.id),
      eligible: (user) => user.permissions.impersonate,
    },
    { type: 'toggle', operation: 'admin_user_patch' },
    { type: 'delete', operation: 'admin_user_delete' },
  ],
  bulkActions: [
    { type: 'disable', operation: 'admin_user_patch' },
    { type: 'enable', operation: 'admin_user_patch' },
  ],
  rowLabel: (user) => user.login,
  messages: {
    confirmDisable: t('user.dialog.confirm_disable'),
    confirmDelete: t('user.dialog.confirm_delete'),
    deleteDetail: t('user.dialog.delete_detail'),
    deleteLabel: t('user.dialog.delete_button'),
    disabled: t('user.notify.disabled'),
    enabled: t('user.notify.enabled'),
    deleted: t('user.notify.deleted'),
  },
});

export const userForm = defineFormScreen<AdminUser>({
  resource: RESOURCE,
  title: { create: t('user.editor.title_new'), edit: t('user.editor.title_edit'), view: t('user.editor.title_view') },
  description: { create: t('user.editor.description_new'), edit: t('user.editor.description_edit') },
  icon: 'user',
  back: 'user_index',
  editRoute: 'user_edit',
  leaveKey: 'user',
  initial: () => ({ email: '', login: '', firstname: '', lastname: '', role: 'contributor', disabled: false }),
  sections: [
    {
      title: t('user.editor.section_identity'),
      description: t('user.editor.section_identity_description'),
      kind: 'label',
      fields: [
        { type: 'text', name: 'email', label: t('user.editor.email'), maxlength: 180 },
        {
          type: 'text',
          name: 'login',
          label: t('user.editor.login'),
          help: t('user.editor.login_help'),
          maxlength: 100,
        },
        { type: 'text', name: 'firstname', label: t('user.editor.firstname'), maxlength: 100 },
        { type: 'text', name: 'lastname', label: t('user.editor.lastname'), maxlength: 100 },
      ],
    },
    {
      title: t('user.editor.section_rights'),
      description: t('user.editor.section_rights_description'),
      kind: 'rights',
      fields: [
        {
          type: 'component',
          name: 'role',
          submit: true,
          component: () => import('@admin/Modules/User/UserRoleField.vue'),
        },
      ],
    },
    {
      title: t('user.editor.section_status'),
      description: t('user.editor.section_status_description'),
      kind: 'status',
      on: 'edit',
      fields: [
        { type: 'switch', name: 'disabled', label: t('user.editor.disabled'), help: t('user.editor.disabled_help') },
      ],
    },
    {
      title: t('user.editor.section_access'),
      description: t('user.editor.section_access_description'),
      kind: 'info',
      on: 'edit',
      fields: [
        { type: 'component', name: 'access', component: () => import('@admin/Modules/User/UserAccessSection.vue') },
      ],
    },
  ],
  meta: [
    'createdAt',
    'updatedAt',
    {
      name: 'lastLoginAt',
      label: t('user.editor.meta_last_login'),
      value: (user) => user.lastLoginAt,
      date: true,
      empty: t('user.editor.meta_never'),
    },
  ],
  read: { operation: 'admin_user_get' },
  create: { operation: 'admin_user_post' },
  update: { operation: 'admin_user_patch' },
  delete: { operation: 'admin_user_delete' },
  messages: {
    created: t('user.notify.created'),
    saved: t('user.notify.saved'),
    confirmDelete: t('user.dialog.confirm_delete'),
    deleteDetail: t('user.dialog.delete_detail'),
    deleteLabel: t('user.dialog.delete_button'),
    deleted: t('user.notify.deleted'),
  },
  rowLabel: (user) => user.login || user.email || '',
});
