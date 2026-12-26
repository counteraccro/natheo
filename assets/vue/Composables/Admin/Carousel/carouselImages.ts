/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Liste des images d'un carrousel : ajout, déplacement, légendes et valeurs envoyées à l'API
 */
import { MEDIA_COLLECTION } from '@/vue/Composables/Admin/Media/useMediaExplorer';
import type { AdminCarouselImage, AdminCarouselMedia } from '@/ts/Admin/Api/AdminCarousel.type';

/** Nombre d'images maximal, contrôlé par l'API */
export const CAROUSEL_MAX_IMAGES = 50;

/**
 * Image sans légende
 * @param media
 * @param locales langues du site
 */
export function carouselImage(media: AdminCarouselMedia, locales: string[]): AdminCarouselImage {
  const { id, title, alt, url, thumbnailUrl, mediumUrl, width, height, trashed } = media;
  return {
    media: { id, title, alt, url, thumbnailUrl, mediumUrl, width, height, trashed },
    translations: locales.map((locale) => ({ locale, caption: '' })),
  };
}

/**
 * Image déplacée de from vers to
 * @param images
 * @param from
 * @param to
 */
export function moveImage(images: AdminCarouselImage[], from: number, to: number): AdminCarouselImage[] {
  if (from === to || !images[from] || to < 0 || to >= images.length) return images;
  const moved = [...images];
  moved.splice(to, 0, ...moved.splice(from, 1));
  return moved;
}

/**
 * Légende d'une image dans une langue, vide sans légende
 * @param image
 * @param locale
 */
export function captionOf(image: AdminCarouselImage, locale: string): string {
  return image.translations.find((translation) => translation.locale === locale)?.caption ?? '';
}

/**
 * Images avec une légende modifiée
 * @param images
 * @param index
 * @param locale
 * @param caption
 */
export function withCaption(
  images: AdminCarouselImage[],
  index: number,
  locale: string,
  caption: string
): AdminCarouselImage[] {
  return images.map((image, position) =>
    position === index
      ? {
          ...image,
          translations: image.translations.map((translation) =>
            translation.locale === locale ? { ...translation, caption } : translation
          ),
        }
      : image
  );
}

/**
 * Nombre d'images qui ont une légende dans une langue
 * @param images
 * @param locale
 */
export function captionCount(images: AdminCarouselImage[], locale: string): number {
  return images.filter((image) => captionOf(image, locale).trim() !== '').length;
}

/**
 * Images envoyées à l'API : médias par leur IRI
 * @param images
 * @param iri
 */
export function serializeImages(
  images: AdminCarouselImage[],
  iri: (collection: string, id: number | string) => string
): { media: string; translations: { locale: string; caption: string }[] }[] {
  return images.map((image) => ({
    media: iri(MEDIA_COLLECTION, image.media.id),
    translations: image.translations.map(({ locale, caption }) => ({ locale, caption: caption ?? '' })),
  }));
}
