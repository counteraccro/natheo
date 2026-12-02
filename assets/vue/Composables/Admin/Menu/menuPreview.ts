/**
 * @author Gourdon Aymeric
 * @version 1.1
 * Conversion du menu en cours d'édition en ressource Menu de l'API v2, pour l'aperçu au design du thème :
 * élément désactivé ou lien vers une page non publiée masqué avec ses enfants
 */
import { allowsElementLayout } from '@/vue/Composables/Admin/Menu/menuLayouts';
import type { MenuElement } from '@/ts/Menu/Menu.type';
import type {
  Menu as ApiMenu,
  MenuElement as ApiMenuElement,
  MenuElementLayout,
  MenuPosition,
  MenuType,
} from '@/ts/Front/Api/Menu.type';
import type { MenuPreviewInput } from '@/ts/Menu/MenuPreview.type';
import type { PageCategory } from '@/ts/Front/Api/Page.type';
import type { AdminMenuTreeElement } from '@/ts/Admin/Api/AdminMenu.type';

/** Menu du formulaire : position et type peut-être non enregistrés, arbre de l'API */
export interface AdminMenuPreviewSource {
  id: number;
  position: MenuPosition;
  type: MenuType;
  elements: AdminMenuTreeElement[];
  /** Mise en page choisie dans la ligne ouverte, pas encore enregistrée */
  line?: { id: number; layout: MenuElementLayout | null } | null;
}

/**
 * Menu au format de l'API v2 depuis l'arbre d'AdminMenu, dans la langue donnée ; la mise en page d'un élément ne
 * s'applique qu'au premier niveau d'un type qui l'admet, comme sur le serveur
 * @param source
 * @param locale
 */
export function adminMenuToApiMenu(source: AdminMenuPreviewSource, locale: string): ApiMenu {
  const layouts = allowsElementLayout(source.type);
  const convert = (elements: AdminMenuTreeElement[], depth: number): ApiMenuElement[] =>
    elements
      .filter(
        (element) =>
          !element.disabled && (element.page === null || (element.page.status === 'publish' && !element.page.disabled))
      )
      .map((element) => {
        const translation = element.translations.find((row) => row.locale === locale);
        const layout = source.line?.id === element.id ? source.line.layout : element.layout;
        return {
          id: element.id,
          label: translation?.label || element.label,
          target: element.target,
          url: element.page ? null : translation?.url || null,
          pageSlug: element.page
            ? (element.page.translations.find((row) => row.locale === locale)?.slug ?? null)
            : null,
          pageCategory: (element.page?.category ?? null) as PageCategory | null,
          position: element.position,
          layout: depth === 0 && layouts ? layout : null,
          children: convert(element.children, depth + 1),
        };
      });
  return {
    '@id': '',
    '@type': 'Menu',
    id: source.id,
    type: source.type,
    position: source.position,
    elements: convert(source.elements, 0),
  };
}

/**
 * Menu au format de l'API v2, null tant que son type ou sa position n'est pas connu
 */
export function toApiMenu(source: MenuPreviewInput): ApiMenu | null {
  const type = source.slugs.types[String(source.menu.type)];
  const position = source.slugs.positions[String(source.menu.position)];
  if (type === undefined || position === undefined) {
    return null;
  }

  return {
    '@id': '',
    '@type': 'Menu',
    id: source.menu.id ?? 0,
    type,
    position,
    elements: toApiElements(source.menu.menuElements ?? [], source),
  };
}

function toApiElements(elements: MenuElement[], source: MenuPreviewInput): ApiMenuElement[] {
  return [...elements]
    .sort((a, b) => a.renderOrder - b.renderOrder)
    .flatMap((element) => {
      const pageId = Number(element.page);
      const hasPage = pageId > 0;
      const previewPage = hasPage ? source.previewPages[String(pageId)] : undefined;
      if (element.disabled || (hasPage && previewPage?.published !== true)) {
        return [];
      }

      const translation = element.menuElementTranslations.find((item) => item.locale === source.locale);
      return [
        {
          id: element.id,
          label: translation?.textLink ?? '',
          target: element.linkTarget,
          url: hasPage ? null : translation?.externalLink || null,
          pageSlug: hasPage ? (source.pages[String(pageId)]?.[source.locale]?.url ?? null) : null,
          pageCategory: previewPage?.category ?? null,
          position: element.renderOrder,
          layout: null,
          children: toApiElements(element.children ?? [], source),
        },
      ];
    });
}
