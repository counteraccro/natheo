/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Contenu d'une page dans l'éditeur : formulaire complété pour chaque langue du site, corps envoyé à l'API
 */
import { CAROUSEL_COLLECTION } from '@/vue/Composables/Admin/Carousel/useCarouselChoice';
import { pageSlotCount } from '@/vue/Composables/Admin/Page/pageStates';
import type {
  AdminPageBlock,
  AdminPageCarouselBlock,
  AdminPageContent,
  AdminPageFaqBlock,
  AdminPageListingBlock,
  AdminPageMetas,
  AdminPageTextBlock,
  AdminPageTranslation,
} from '@/ts/Admin/Api/AdminPage.type';

/** Traduction du formulaire, métas toujours présentes */
export interface PageFormTranslation extends AdminPageTranslation {
  metas: AdminPageMetas;
}

/** Contenu édité : une traduction par langue du site dans leur ordre, blocs triés par emplacement */
export interface PageForm extends AdminPageContent {
  translations: PageFormTranslation[];
  comments: NonNullable<AdminPageContent['comments']>;
}

/** Valeurs d'une nouvelle page */
export interface PageDefaults {
  locales: string[];
  openComment: boolean;
  commentWaitValidation: boolean;
}

/** Chemins des ressources liées, pour écrire leurs IRI */
export const TAG_COLLECTION = '/admin/tags';
export const MENU_COLLECTION = '/admin/menus';
export const FAQ_COLLECTION = '/admin/faqs';

/** Longueurs maximales, celles de ValidPageContentValidator */
export const PAGE_LIMITS = { title: 255, slug: 255, description: 300, keywords: 255, meta: 255, reason: 1000 };

const emptyMetas = (): AdminPageMetas => ({ description: '', keywords: '', author: '', copyright: '' });

/**
 * Textes d'un bloc texte, un par langue du site
 * @param block
 * @param locales
 */
function textTranslations(block: AdminPageTextBlock | undefined, locales: string[]): AdminPageTextBlock {
  return {
    translations: locales.map((locale) => ({
      locale,
      text: block?.translations.find((translation) => translation.locale === locale)?.text ?? '',
    })),
  };
}

/**
 * Contenu d'un nouveau bloc, vide
 * @param type
 * @param locales
 */
export function emptyBlockContent(type: AdminPageBlock['type'], locales: string[]): AdminPageBlock['content'] {
  if (type === 'faq') return { faq: null };
  if (type === 'listing') return { category: 'page' };
  if (type === 'carousel') return { carousel: null };
  return textTranslations(undefined, locales);
}

/**
 * Formulaire d'une page enregistrée, d'un brouillon ou d'une révision : une traduction vide pour une langue du site
 * absente, à remplir avant d'enregistrer
 * @param content
 * @param locales langues du site, dans leur ordre
 */
export function toPageForm(content: Partial<AdminPageContent>, locales: string[]): PageForm {
  const translations = content.translations ?? [];
  return {
    category: content.category ?? 'page',
    render: content.render ?? 'one_block',
    headerImage: content.headerImage ?? null,
    comments: content.comments ?? { open: true, rule: 'wait_validation' },
    translations: locales.map((locale) => {
      const translation = translations.find((item) => item.locale === locale);
      return {
        locale,
        title: translation?.title ?? '',
        slug: translation?.slug ?? '',
        metas: { ...emptyMetas(), ...(translation?.metas ?? {}) },
      };
    }),
    blocks: [...(content.blocks ?? [])]
      .sort((a, b) => a.slot - b.slot)
      .map((block) => ({
        ...block,
        content:
          block.type === 'text' ? textTranslations(block.content as AdminPageTextBlock, locales) : { ...block.content },
      })),
    tags: [...(content.tags ?? [])],
    menus: [...(content.menus ?? [])],
  };
}

/**
 * Formulaire d'une nouvelle page
 * @param defaults
 */
export function newPageForm(defaults: PageDefaults): PageForm {
  return toPageForm(
    {
      comments: {
        open: defaults.openComment,
        rule: defaults.commentWaitValidation ? 'wait_validation' : 'validate',
      },
      blocks: [{ id: null, slot: 1, type: 'text', content: emptyBlockContent('text', defaults.locales) }],
    },
    defaults.locales
  );
}

/**
 * Corps envoyé à l'API : ressources liées par leur IRI
 * @param form
 * @param iri IRI d'un élément d'une collection
 */
export function toPagePayload(
  form: PageForm,
  iri: (collection: string, id: number) => string
): Record<string, unknown> {
  return {
    category: form.category,
    render: form.render,
    headerImage: form.headerImage || null,
    comments: { ...form.comments },
    translations: form.translations.map((translation) => ({
      locale: translation.locale,
      title: translation.title,
      slug: translation.slug,
      metas: { ...translation.metas },
    })),
    blocks: form.blocks.map((block) => {
      let content: Record<string, unknown>;
      if (block.type === 'faq') {
        const faq = (block.content as AdminPageFaqBlock).faq;
        content = { faq: faq === null ? null : iri(FAQ_COLLECTION, faq.id) };
      } else if (block.type === 'listing') {
        content = { category: (block.content as AdminPageListingBlock).category };
      } else if (block.type === 'carousel') {
        const carousel = (block.content as AdminPageCarouselBlock).carousel;
        content = { carousel: carousel === null ? null : iri(CAROUSEL_COLLECTION, carousel.id) };
      } else {
        content = { translations: (block.content as AdminPageTextBlock).translations.map((text) => ({ ...text })) };
      }
      return { id: block.id, slot: block.slot, type: block.type, content };
    }),
    tags: form.tags.map((tag) => iri(TAG_COLLECTION, tag.id)),
    menus: form.menus.map((menu) => iri(MENU_COLLECTION, menu.id)),
  };
}

/**
 * Blocs placés au-delà des emplacements d'une mise en page, retirés si elle est choisie
 * @param form
 * @param render
 */
export function blocksOutside(form: PageForm, render: string): AdminPageBlock[] {
  const count = pageSlotCount(render);
  return form.blocks.filter((block) => block.slot > count);
}

/**
 * Adresse tirée d'un titre : minuscules sans accent, chiffres et tirets entre les mots
 * @param title
 */
export function slugify(title: string): string {
  return title
    .normalize('NFD')
    .replace(/\p{M}/gu, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '');
}
