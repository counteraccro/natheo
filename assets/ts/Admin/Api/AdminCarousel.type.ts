/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource AdminCarousel de l'API v2 (GET /admin/carousels)
 */
import type { ScreenAuthor } from '@/ts/Admin/Screen/Screen.type';
import type { AdminMedia } from '@/ts/Admin/Api/AdminMedia.type';
import type { CarouselFormat } from '@/ts/Global/Carousel/CarouselFormat.type';

export interface AdminCarouselTitleTranslation {
  locale: string;
  title: string;
}

/** Légende d'une langue, null ou vide sans légende */
export interface AdminCarouselCaption {
  locale: string;
  caption: string | null;
}

/** Média résumé dans un carrousel */
export type AdminCarouselMedia = Pick<
  AdminMedia,
  'id' | 'title' | 'alt' | 'url' | 'thumbnailUrl' | 'mediumUrl' | 'width' | 'height' | 'trashed'
>;

export interface AdminCarouselImage {
  media: AdminCarouselMedia;
  /** Une ligne par langue du site */
  translations: AdminCarouselCaption[];
}

export interface AdminCarouselPermissions {
  edit: boolean;
  disable: boolean;
  delete: boolean;
}

export interface AdminCarousel {
  id: number;
  /** Titre dans la langue de contenu */
  title: string;
  format: CarouselFormat;
  disabled: boolean;
  imageCount: number;
  /** Images hors corbeille, les seules affichées sur le site */
  visibleImageCount: number;
  /** Pages qui l'affichent, brouillons compris */
  pageCount: number;
  /** FAQ dont une réponse l'affiche */
  faqCount: number;
  /** Collection seulement : miniatures des trois premières images */
  previewUrls?: string[];
  /** Lecture d'un élément seulement */
  translations: AdminCarouselTitleTranslation[];
  /** Lecture d'un élément seulement, dans l'ordre d'affichage */
  images?: AdminCarouselImage[];
  author: ScreenAuthor | null;
  createdAt: string | null;
  updatedAt: string | null;
  permissions: AdminCarouselPermissions;
}

/** Résumé d'un carrousel */
export type AdminCarouselSummary = Pick<
  AdminCarousel,
  'id' | 'title' | 'disabled' | 'format' | 'imageCount' | 'visibleImageCount'
>;
