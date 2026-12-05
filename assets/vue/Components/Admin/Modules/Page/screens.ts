/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écran de liste du module Pages ; l'éditeur est un écran spécifique (PageEditor.vue)
 */
import { defineCollectionScreen, translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import { PAGE_STATUSES, PAGE_VALIDATION_FILTERS } from '@/vue/Composables/Admin/Page/pageStates';
import { PAGE_COLLECTION } from '@/vue/Composables/Admin/Page/pageSearch';
import type { AdminPage } from '@/ts/Admin/Api/AdminPage.type';

const PATCH = 'admin_page_patch';

/**
 * La page peut être archivée : ni déjà archivée, ni landing page
 * @param page
 */
const archivable = (page: AdminPage): boolean => page.status !== 'archived' && !page.landingPage;

export const pageCollection = defineCollectionScreen<AdminPage>({
  resource: PAGE_COLLECTION,
  title: t('page.collection.title'),
  description: t('page.collection.description'),
  icon: 'file',
  read: { operation: 'admin_page_get_collection' },
  columns: [
    { key: 'id', label: t('page.collection.column_id'), sortable: true },
    {
      key: 'title',
      label: t('page.collection.column_title'),
      sortable: true,
      component: () => import('@admin/Modules/Page/PageTitleCell.vue'),
    },
    {
      key: 'status',
      label: t('page.collection.column_status'),
      sortable: true,
      component: () => import('@admin/Modules/Page/PageStatusBadge.vue'),
    },
    {
      key: 'category',
      label: t('page.collection.column_category'),
      hideBelow: 'lg',
      component: () => import('@admin/Modules/Page/PageCategoryCell.vue'),
    },
    {
      key: 'tags',
      label: t('page.collection.column_tags'),
      hideBelow: 'lg',
      component: () => import('@admin/Modules/Page/PageTagsCell.vue'),
    },
    { key: 'commentCount', label: t('page.collection.column_comments'), type: 'number', hideBelow: 'md' },
    { key: 'readCount', label: t('page.collection.column_reads'), type: 'number', hideBelow: 'md' },
    { key: 'updatedAt', label: t('page.collection.column_updated_at'), sortable: true, type: 'date', hideBelow: 'lg' },
    { key: 'author', label: t('page.collection.column_author'), type: 'author', hideBelow: 'lg' },
  ],
  filters: [
    {
      type: 'select',
      param: 'pageStatus',
      label: t('page.collection.filter_status'),
      allLabel: t('page.collection.filter_status_all'),
      options: PAGE_STATUSES.map((status) => ({ value: status.value, label: status.label })),
    },
    'status',
    'author',
    {
      type: 'select',
      param: 'validation',
      label: t('page.collection.filter_validation'),
      allLabel: t('page.collection.filter_validation_all'),
      options: PAGE_VALIDATION_FILTERS,
    },
  ],
  create: { route: 'page_new', label: t('page.collection.button_new'), operation: 'admin_page_post' },
  actions: [
    { type: 'edit', route: 'page_edit', operation: PATCH },
    {
      type: 'patch',
      id: 'landing',
      label: t('page.collection.action_landing'),
      icon: 'star',
      operation: PATCH,
      payload: { landingPage: true },
      eligible: (page) => page.status === 'publish' && !page.disabled && !page.landingPage,
      confirm: t('page.dialog.confirm_landing'),
      success: t('page.notify.landing'),
      related: (_page, rows) => rows.filter((row) => row.landingPage).map((row) => row.id),
    },
    { type: 'toggle', operation: PATCH },
    {
      type: 'patch',
      id: 'archive',
      label: t('page.collection.action_archive'),
      icon: 'archive',
      operation: PATCH,
      payload: { status: 'archived' },
      eligible: archivable,
      confirm: t('page.dialog.confirm_archive'),
      success: t('page.notify.archived'),
    },
    { type: 'delete', operation: 'admin_page_delete' },
  ],
  bulkActions: [
    { type: 'enable', operation: PATCH },
    { type: 'disable', operation: PATCH },
    {
      type: 'patch',
      id: 'archive',
      label: t('page.collection.bulk_archive'),
      icon: 'archive',
      operation: PATCH,
      payload: { status: 'archived' },
      eligible: archivable,
      confirm: t('page.dialog.confirm_bulk_archive'),
    },
  ],
  rowLabel: (page) => page.title,
  deletable: (page) => !page.landingPage,
  disableable: (page) => !page.landingPage && page.status !== 'archived',
  messages: {
    confirmDisable: t('page.dialog.confirm_disable'),
    confirmDelete: t('page.dialog.confirm_delete'),
    disabled: t('page.notify.disabled'),
    enabled: t('page.notify.enabled'),
    deleted: t('page.notify.deleted'),
    authorMe: t('page.collection.filter_author_me'),
  },
});
