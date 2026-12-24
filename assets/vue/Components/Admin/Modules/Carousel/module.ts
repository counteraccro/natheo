/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module Carrousels : liste, création et édition des carrousels
 */
import { collectionRoute, defineAdminModule, formRoute } from '@/vue/Composables/Admin/defineAdminModule';
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import { carouselCollection, carouselForm } from '@admin/Modules/Carousel/screens';

export default defineAdminModule({
  id: 'carousel',
  domains: ['carousel'],
  changes: {
    format: t('carousel.editor.section_format'),
    images: t('carousel.editor.section_images'),
  },
  routes: [
    collectionRoute('/carousels', 'carousel_index', carouselCollection),
    formRoute('/carousels/new', 'carousel_new', carouselForm),
    formRoute('/carousels/:id(\\d+)', 'carousel_edit', carouselForm, ['carousel_index']),
  ],
});
