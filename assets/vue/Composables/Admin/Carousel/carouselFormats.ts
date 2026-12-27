/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Libellé et explication des formats d'un carrousel
 */
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import type { CarouselFormat } from '@/ts/Global/Carousel/CarouselFormat.type';

export interface CarouselFormatView {
  value: CarouselFormat;
  /** Clés de traduction */
  label: string;
  description: string;
}

export const CAROUSEL_FORMATS: CarouselFormatView[] = [
  {
    value: 'full_width',
    label: t('carousel.format.full_width'),
    description: t('carousel.format.full_width_description'),
  },
  {
    value: 'thumbnails',
    label: t('carousel.format.thumbnails'),
    description: t('carousel.format.thumbnails_description'),
  },
  { value: 'multiple', label: t('carousel.format.multiple'), description: t('carousel.format.multiple_description') },
];
