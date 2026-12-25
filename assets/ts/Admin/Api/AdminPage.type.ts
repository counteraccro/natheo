/**
 * @author Gourdon Aymeric
 * @version 2.0
 * Ressources AdminPage, AdminPageDraft et AdminPageRevision de l'API v2 (/admin/pages, /admin/page_drafts,
 * /admin/page_revisions)
 */
import type { AdminCarousel } from '@/ts/Admin/Api/AdminCarousel.type';
import type { ScreenAuthor } from '@/ts/Admin/Screen/Screen.type';

/** Slugs de PageStatus */
export type AdminPageStatus = 'publish' | 'draft' | 'archived';

/** Slugs de PageValidationStatus */
export type AdminPageValidationStatus = 'none' | 'pending' | 'refused';

/** Slugs de PageValidationDecision */
export type AdminPageValidationDecision = 'submit' | 'withdraw' | 'approve' | 'refuse';

/** Slugs de MenuPageLock : raison pour laquelle l'utilisateur ne peut pas changer les menus d'une page */
export type AdminPageMenuLock = 'forbidden' | 'archived' | 'pending' | 'validation';

/** Slugs de PageRender */
export type AdminPageRender =
  | 'one_block'
  | 'two_block'
  | 'three_block'
  | 'two_block_bottom'
  | 'three_block_bottom'
  | 'one_two_block'
  | 'two_one_block'
  | 'two_two_block';

/** Slugs de PageContentType */
export type AdminPageBlockType = 'text' | 'faq' | 'listing' | 'carousel';

/** Droits de l'utilisateur sur une page */
export interface AdminPagePermissions {
  edit: boolean;
  disable: boolean;
  delete: boolean;
}

/** Métas d'une langue, lues avec une page */
export interface AdminPageMetas {
  description: string;
  keywords: string;
  author: string;
  copyright: string;
}

export interface AdminPageTranslation {
  locale: string;
  title: string;
  slug: string;
  /** Présentes dans la lecture d'une page, absentes de la liste */
  metas?: AdminPageMetas | null;
}

/** Menu affiché par une page */
export interface AdminPageMenu {
  id: number;
  name: string;
  /** Slug de MenuPosition */
  position: string;
}

/** Tag d'une page, libellé dans la langue de contenu */
export interface AdminPageTag {
  id: number;
  label: string;
  color: string;
  disabled: boolean;
}

/** FAQ affichée par un bloc */
export interface AdminPageFaq {
  id: number;
  title: string;
  disabled: boolean;
}

export interface AdminPageTextBlock {
  translations: { locale: string; text: string }[];
}

export interface AdminPageFaqBlock {
  faq: AdminPageFaq | null;
}

export interface AdminPageListingBlock {
  /** Slug de PageCategory */
  category: string;
}

/** Carrousel affiché par un bloc */
export type AdminPageCarousel = Pick<
  AdminCarousel,
  'id' | 'title' | 'disabled' | 'format' | 'imageCount' | 'visibleImageCount'
>;

export interface AdminPageCarouselBlock {
  carousel: AdminPageCarousel | null;
}

export type AdminPageBlockContent =
  AdminPageTextBlock | AdminPageFaqBlock | AdminPageListingBlock | AdminPageCarouselBlock;

/** Bloc placé dans un emplacement de la mise en page */
export interface AdminPageBlock {
  /** Null pour un bloc pas encore enregistré */
  id: number | null;
  slot: number;
  type: AdminPageBlockType;
  content: AdminPageBlockContent;
}

export interface AdminPageComments {
  open: boolean;
  /** Slug de CommentStatus : statut d'un nouveau commentaire */
  rule: string;
}

/** Contenu d'une page, commun à la page, à son brouillon et aux révisions */
export interface AdminPageContent {
  /** Slug de PageCategory */
  category: string;
  render: AdminPageRender;
  headerImage: string | null;
  comments: AdminPageComments | null;
  translations: AdminPageTranslation[];
  blocks: AdminPageBlock[];
  tags: AdminPageTag[];
  menus: AdminPageMenu[];
}

/** Soumission ou refus en cours */
export interface AdminPageValidationState {
  status: AdminPageValidationStatus;
  user: ScreenAuthor | null;
  at: string | null;
  comment: string | null;
}

/** Actions de publication permises à l'utilisateur */
export interface AdminPageCan {
  publish: boolean;
  submit: boolean;
  validate: boolean;
}

/** Adresses sur le site public dans une langue */
export interface AdminPageLink {
  locale: string;
  /** Adresse en ligne, null pour une page jamais publiée */
  url: string | null;
  preview: string;
}

/** Résumé d'une page, lu par la liste et par les autres modules */
export interface AdminPage {
  id: number;
  /** Titre dans la langue de contenu */
  title: string;
  status: AdminPageStatus;
  disabled: boolean;
  validationStatus: AdminPageValidationStatus;
  landingPage: boolean;
  hasDraft: boolean;
  /** Slug de PageCategory */
  category: string;
  translations: AdminPageTranslation[];
  menus: AdminPageMenu[];
  tags: AdminPageTag[];
  author: ScreenAuthor | null;
  validation: AdminPageValidationState | null;
  readCount: number;
  commentCount: number;
  createdAt: string | null;
  updatedAt: string | null;
  permissions: AdminPagePermissions;
  /** Null quand l'utilisateur peut changer les menus de la page */
  menuLock: AdminPageMenuLock | null;
}

/** Lecture d'une page : version enregistrée, la version en ligne pour une page publiée */
export interface AdminPageItem extends AdminPage, AdminPageContent {
  can: AdminPageCan;
  links: AdminPageLink[];
}

/** Brouillon d'une page publiée, identifiant de la page */
export interface AdminPageDraft extends AdminPageContent {
  id: number;
  title: string;
  author: ScreenAuthor | null;
  createdAt: string | null;
  updatedAt: string | null;
}

/** Sauvegarde automatique ; le contenu n'est lu qu'avec une révision seule */
export interface AdminPageRevision extends Partial<AdminPageContent> {
  id: number;
  /** IRI de la page, null pour une page pas encore créée */
  page: string | null;
  author: ScreenAuthor | null;
  createdAt: string | null;
}
