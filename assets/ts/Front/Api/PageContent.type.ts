/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Ressource PageContent de l'API v2 : un bloc de contenu d'une page
 */
import type { JsonLdResource } from '@/ts/Global/Api/Hydra.type';
import type { PageCategory } from '@/ts/Front/Api/Page.type';
import type { CarouselFormat } from '@/ts/Global/Carousel/CarouselFormat.type';

export type PageContentType = 'text' | 'faq' | 'listing' | 'carousel';

export interface TextContent {
  /** Un élément data-carousel-id y marque la place de chaque carrousel */
  html: string;
  /** Carrousels cités par le texte */
  carousels: CarouselContent[];
}

export interface FaqContentQuestion {
  title: string;
  answer: string;
}

export interface FaqContentCategory {
  title: string;
  questions: FaqContentQuestion[];
}

export interface FaqContent {
  title: string;
  categories: FaqContentCategory[];
  /** Carrousels cités par les réponses */
  carousels: CarouselContent[];
}

export interface ListingContent {
  category: PageCategory;
  title: string;
  /** URL de la collection des pages de la catégorie */
  pages: string;
}

export interface CarouselContentImage {
  /** Fichier original */
  url: string;
  /** Versions de 1600 px et 480 px de côté au plus, null si elles n'existent pas */
  mediumUrl: string | null;
  thumbnailUrl: string | null;
  /** Dimensions de l'original, en pixels */
  width: number | null;
  height: number | null;
  /** Vide sans texte alternatif */
  alt: string;
  caption: string | null;
}

export interface CarouselContent {
  id: number;
  title: string;
  format: CarouselFormat;
  images: CarouselContentImage[];
}

/** Contenu d'un bloc selon son type */
export interface PageContentByType {
  text: TextContent;
  faq: FaqContent;
  listing: ListingContent;
  carousel: CarouselContent;
}

/** Bloc tel qu'il figure dans une page (groupe page:read) */
export interface PageContentSummary extends JsonLdResource {
  id: number;
  type: PageContentType;
  position: number;
}

/** Bloc complet (groupe page_content:read) */
export interface PageContent<T extends PageContentType = PageContentType> extends PageContentSummary {
  type: T;
  content: PageContentByType[T] | null;
}
