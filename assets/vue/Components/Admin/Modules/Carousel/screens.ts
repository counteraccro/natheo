/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Écrans du module Carrousels : liste avec aperçu, formulaire du titre, du format, des images et du statut
 */
import {
  defineCollectionScreen,
  defineFormScreen,
  translationKey as t,
} from '@/vue/Composables/Admin/Screen/defineScreen';
import { serializeImages } from '@/vue/Composables/Admin/Carousel/carouselImages';
import type { AdminCarousel } from '@/ts/Admin/Api/AdminCarousel.type';

const RESOURCE = '/admin/carousels';

export const carouselCollection = defineCollectionScreen<AdminCarousel>({
  resource: RESOURCE,
  title: t('carousel.collection.title'),
  description: t('carousel.collection.description'),
  icon: 'image',
  read: { operation: 'admin_carousel_get_collection' },
  columns: [
    { key: 'id', label: t('carousel.collection.column_id'), sortable: true, hidden: true },
    {
      key: 'previewUrls',
      label: t('carousel.collection.column_preview'),
      lead: true,
      component: () => import('@admin/Modules/Carousel/CarouselPreviewCell.vue'),
    },
    { key: 'title', label: t('carousel.collection.column_title'), sortable: true },
    {
      key: 'format',
      label: t('carousel.collection.column_format'),
      hideBelow: 'md',
      component: () => import('@admin/Modules/Carousel/CarouselFormatCell.vue'),
    },
    { key: 'imageCount', label: t('carousel.collection.column_images'), type: 'number', hideBelow: 'md' },
    { key: 'pageCount', label: t('carousel.collection.column_pages'), type: 'number', hideBelow: 'lg' },
    { key: 'faqCount', label: t('carousel.collection.column_faqs'), type: 'number', hideBelow: 'lg' },
    { key: 'author', label: t('carousel.collection.column_author'), type: 'author', hideBelow: 'lg' },
    {
      key: 'updatedAt',
      label: t('carousel.collection.column_updated_at'),
      sortable: true,
      type: 'date',
      hideBelow: 'lg',
    },
  ],
  filters: ['status', 'author'],
  create: { route: 'carousel_new', label: t('carousel.collection.button_new'), operation: 'admin_carousel_post' },
  actions: [
    { type: 'edit', route: 'carousel_edit', operation: 'admin_carousel_patch' },
    { type: 'toggle', operation: 'admin_carousel_patch' },
    { type: 'delete', operation: 'admin_carousel_delete' },
  ],
  bulkActions: [
    { type: 'disable', operation: 'admin_carousel_patch' },
    { type: 'enable', operation: 'admin_carousel_patch' },
    { type: 'delete', operation: 'admin_carousel_delete' },
  ],
  rowLabel: (carousel) => carousel.title,
  deletable: (carousel) => carousel.pageCount === 0 && carousel.faqCount === 0,
  messages: {
    confirmDisable: t('carousel.dialog.confirm_disable'),
    confirmDelete: t('carousel.dialog.confirm_delete'),
    disabled: t('carousel.notify.disabled'),
    enabled: t('carousel.notify.enabled'),
    deleted: t('carousel.notify.deleted'),
  },
});

export const carouselForm = defineFormScreen<AdminCarousel>({
  resource: RESOURCE,
  title: {
    create: t('carousel.editor.title_new'),
    edit: t('carousel.editor.title_edit'),
    view: t('carousel.editor.title_view'),
  },
  icon: 'image',
  back: 'carousel_index',
  editRoute: 'carousel_edit',
  leaveKey: 'carousel',
  initial: () => ({ format: 'full_width', disabled: false, translations: [], images: [] }),
  sections: [
    {
      title: t('carousel.editor.section_title'),
      description: t('carousel.editor.section_title_description'),
      kind: 'label',
      fields: [
        {
          type: 'translations',
          name: 'translations',
          field: 'title',
          label: t('carousel.editor.title'),
          help: t('carousel.editor.title_help'),
          maxlength: 255,
          copyFromCurrent: true,
        },
      ],
    },
    {
      title: t('carousel.editor.section_format'),
      description: t('carousel.editor.section_format_description'),
      kind: 'appearance',
      fields: [
        {
          type: 'component',
          name: 'format',
          submit: true,
          component: () => import('@admin/Modules/Carousel/CarouselFormatField.vue'),
        },
      ],
    },
    {
      title: t('carousel.editor.section_images'),
      description: t('carousel.editor.section_images_description'),
      kind: 'images',
      fields: [
        {
          type: 'component',
          name: 'images',
          submit: true,
          component: () => import('@admin/Modules/Carousel/CarouselImagesField.vue'),
          serialize: (data, iri) => ({ images: serializeImages((data as Partial<AdminCarousel>).images ?? [], iri) }),
        },
      ],
    },
    {
      title: t('carousel.editor.section_preview'),
      description: t('carousel.editor.section_preview_description'),
      kind: 'appearance',
      fields: [
        {
          type: 'component',
          name: 'preview',
          component: () => import('@admin/Modules/Carousel/CarouselPreviewField.vue'),
        },
      ],
    },
    {
      title: t('carousel.editor.section_status'),
      description: t('carousel.editor.section_status_description'),
      kind: 'status',
      fields: [
        {
          type: 'switch',
          name: 'disabled',
          label: t('carousel.editor.disabled'),
          help: t('carousel.editor.disabled_help'),
        },
      ],
    },
  ],
  meta: [
    'createdAt',
    'updatedAt',
    'author',
    'pageCount',
    {
      name: 'faqCount',
      label: t('carousel.collection.column_faqs'),
      value: (carousel) => String(carousel.faqCount ?? 0),
    },
  ],
  read: { operation: 'admin_carousel_get' },
  create: { operation: 'admin_carousel_post' },
  update: { operation: 'admin_carousel_patch' },
  delete: { operation: 'admin_carousel_delete' },
  messages: {
    created: t('carousel.notify.created'),
    saved: t('carousel.notify.saved'),
    confirmDelete: t('carousel.dialog.confirm_delete'),
    deleteDetail: t('carousel.dialog.delete_detail'),
    deleted: t('carousel.notify.deleted'),
  },
  rowLabel: (carousel) => carousel.title || carousel.translations[0]?.title || '',
});
