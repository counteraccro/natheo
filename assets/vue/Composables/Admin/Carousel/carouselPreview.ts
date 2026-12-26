/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Carrousel du formulaire au format de l'API du site, pour son aperçu
 */
import type { AdminCarousel } from '@/ts/Admin/Api/AdminCarousel.type';
import type { CarouselContent } from '@/ts/Front/Api/PageContent.type';

/**
 * Les images à la corbeille, sans adresse, sont retirées comme sur le site
 * @param carousel valeurs du formulaire
 * @param locale langue du titre et des légendes
 */
export function toCarouselContent(carousel: Partial<AdminCarousel>, locale: string): CarouselContent {
  return {
    id: carousel.id ?? 0,
    title: carousel.translations?.find((translation) => translation.locale === locale)?.title ?? '',
    format: carousel.format ?? 'full_width',
    images: (carousel.images ?? []).flatMap(({ media, translations }) =>
      media.url === null || media.trashed
        ? []
        : [
            {
              url: media.url,
              mediumUrl: media.mediumUrl,
              thumbnailUrl: media.thumbnailUrl,
              width: media.width,
              height: media.height,
              alt: media.alt ?? '',
              caption: translations.find((translation) => translation.locale === locale)?.caption || null,
            },
          ]
    ),
  };
}
