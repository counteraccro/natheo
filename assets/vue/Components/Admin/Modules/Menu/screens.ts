/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écrans du module Menus : liste et formulaire
 */
import {
  defineCollectionScreen,
  defineFormScreen,
  translationKey as t,
} from '@/vue/Composables/Admin/Screen/defineScreen';
import { MENU_POSITIONS } from '@/vue/Composables/Admin/Menu/menuLayouts';
import { PAGE_COLLECTION } from '@/vue/Composables/Admin/Menu/menuPageSearch';
import type { AdminMenu, AdminMenuPage } from '@/ts/Admin/Api/AdminMenu.type';

const RESOURCE = '/admin/menus';
const PATCH = 'admin_menu_patch';

export const menuCollection = defineCollectionScreen<AdminMenu>({
  resource: RESOURCE,
  title: t('menu.collection.title'),
  description: t('menu.collection.description'),
  icon: 'bars',
  read: { operation: 'admin_menu_get_collection' },
  header: () => import('@admin/Modules/Menu/MenuDefaultsAlert.vue'),
  columns: [
    { key: 'id', label: t('menu.collection.column_id'), sortable: true },
    { key: 'name', label: t('menu.collection.column_name'), sortable: true },
    {
      key: 'position',
      label: t('menu.collection.column_position'),
      sortable: true,
      component: () => import('@admin/Modules/Menu/MenuPositionCell.vue'),
    },
    {
      key: 'type',
      label: t('menu.collection.column_type'),
      hideBelow: 'lg',
      component: () => import('@admin/Modules/Menu/MenuTypeCell.vue'),
    },
    {
      key: 'defaultMenu',
      label: t('menu.collection.column_default'),
      component: () => import('@admin/Modules/Menu/MenuDefaultBadge.vue'),
    },
    { key: 'elementCount', label: t('menu.collection.column_elements'), type: 'number', hideBelow: 'md' },
    { key: 'pageCount', label: t('menu.collection.column_pages'), type: 'number', hideBelow: 'md' },
    { key: 'author', label: t('menu.collection.column_author'), type: 'author', hideBelow: 'lg' },
    { key: 'updatedAt', label: t('menu.collection.column_updated_at'), sortable: true, type: 'date', hideBelow: 'lg' },
  ],
  filters: [
    'status',
    'author',
    {
      type: 'select',
      param: 'position',
      label: t('menu.collection.filter_position'),
      allLabel: t('menu.collection.filter_position_all'),
      options: MENU_POSITIONS.map((position) => ({ value: position.value, label: position.label })),
    },
  ],
  create: { route: 'menu_new', label: t('menu.collection.button_new'), operation: 'admin_menu_post' },
  actions: [
    { type: 'edit', route: 'menu_edit', operation: PATCH },
    {
      type: 'patch',
      id: 'default',
      label: t('menu.collection.action_default'),
      icon: 'star',
      operation: PATCH,
      payload: { defaultMenu: true },
      eligible: (menu) => !menu.defaultMenu && !menu.disabled,
      confirm: t('menu.dialog.confirm_default'),
      success: t('menu.notify.default'),
      related: (menu, rows) =>
        rows.filter((row) => row.defaultMenu && row.position === menu.position).map((row) => row.id),
    },
    { type: 'toggle', operation: PATCH },
    { type: 'delete', operation: 'admin_menu_delete' },
  ],
  bulkActions: [
    { type: 'disable', operation: PATCH },
    { type: 'enable', operation: PATCH },
    { type: 'delete', operation: 'admin_menu_delete' },
  ],
  rowLabel: (menu) => menu.name,
  deletable: (menu) => !menu.defaultMenu && menu.pageCount === 0,
  disableable: (menu) => !menu.defaultMenu,
  messages: {
    confirmDisable: t('menu.dialog.confirm_disable'),
    confirmDelete: t('menu.dialog.confirm_delete'),
    disabled: t('menu.notify.disabled'),
    enabled: t('menu.notify.enabled'),
    deleted: t('menu.notify.deleted'),
  },
});

export const menuForm = defineFormScreen<AdminMenu>({
  resource: RESOURCE,
  title: { create: t('menu.editor.title_new'), edit: t('menu.editor.title_edit'), view: t('menu.editor.title_view') },
  description: { create: t('menu.editor.description_new'), edit: t('menu.editor.description_edit') },
  icon: 'bars',
  back: 'menu_index',
  editRoute: 'menu_edit',
  leaveKey: 'menu',
  initial: () => ({
    name: '',
    position: 'header',
    type: 'header_menu_deroulant',
    defaultMenu: false,
    disabled: false,
  }),
  sections: [
    {
      title: t('menu.editor.section_layout'),
      description: t('menu.editor.section_layout_description'),
      kind: 'appearance',
      fields: [
        {
          type: 'text',
          name: 'name',
          label: t('menu.editor.name'),
          help: t('menu.editor.name_help'),
          maxlength: 255,
        },
        {
          type: 'component',
          name: 'layout',
          component: () => import('@admin/Modules/Menu/MenuLayoutField.vue'),
          submit: true,
          names: ['position', 'type'],
        },
      ],
    },
    {
      title: t('menu.editor.section_pages'),
      description: t('menu.editor.section_pages_description'),
      kind: 'pages',
      on: 'edit',
      fields: [
        {
          type: 'component',
          name: 'pages',
          component: () => import('@admin/Modules/Menu/MenuPagesField.vue'),
          submit: true,
          serialize: (menu, iri) => ({
            pages: ((menu.pages as AdminMenuPage[] | undefined) ?? []).map((page) => iri(PAGE_COLLECTION, page.id)),
          }),
        },
      ],
    },
    {
      title: t('menu.editor.section_structure'),
      description: t('menu.editor.section_structure_description'),
      kind: 'structure',
      wide: true,
      on: 'edit',
      fields: [
        {
          type: 'component',
          name: 'elements',
          component: () => import('@admin/Modules/Menu/MenuWorkbenchField.vue'),
        },
      ],
    },
    {
      title: t('menu.editor.section_status'),
      description: t('menu.editor.section_status_description'),
      kind: 'status',
      fields: [
        {
          type: 'switch',
          name: 'defaultMenu',
          label: t('menu.editor.default_menu'),
          help: t('menu.editor.default_menu_help'),
        },
        { type: 'switch', name: 'disabled', label: t('menu.editor.disabled'), help: t('menu.editor.disabled_help') },
      ],
    },
  ],
  meta: [
    'createdAt',
    'updatedAt',
    'author',
    'pageCount',
    { name: 'elementCount', label: t('menu.editor.meta_elements'), value: (menu) => String(menu.elementCount) },
  ],
  read: { operation: 'admin_menu_get' },
  create: { operation: 'admin_menu_post' },
  update: { operation: PATCH },
  delete: { operation: 'admin_menu_delete' },
  messages: {
    created: t('menu.notify.created'),
    saved: t('menu.notify.saved'),
    confirmDelete: t('menu.dialog.confirm_delete'),
    deleted: t('menu.notify.deleted'),
  },
  rowLabel: (menu) => menu.name,
});
