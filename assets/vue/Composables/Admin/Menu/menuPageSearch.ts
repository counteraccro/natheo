/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Recherche d'une page du site dans le module Menus : collection du module Pages, résultats de la dernière réponse
 * retenue
 */
import { pagePath, pageStatusBadge } from '@/vue/Composables/Admin/Menu/menuPageStatus';
import type { ComboboxOption } from '@/ts/Admin/Ui/Form/UiCombobox.type';
import type { Translator } from '@/vue/Composables/Admin/useTranslate';
import type { AdminPage } from '@/ts/Admin/Api/AdminPage.type';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';

/** Collection des pages */
export const PAGE_COLLECTION = '/admin/pages';
/** Opération de la recherche, sans laquelle elle est masquée */
export const PAGE_SEARCH_OPERATION = 'admin_page_get_collection';
/** Nombre de résultats */
export const PAGE_SEARCH_SIZE = 8;

export interface MenuPageSearch {
  /** Pages trouvées ; une recherche abandonnée ne remplace pas celles de la précédente */
  search(term: string, signal?: AbortSignal): Promise<AdminPage[]>;
  /** Page de la dernière recherche retenue */
  find(id: number): AdminPage | undefined;
}

/**
 * Crée la recherche
 * @param api
 */
export function createMenuPageSearch(api: ApiClient): MenuPageSearch {
  let found = new Map<number, AdminPage>();

  return {
    async search(term, signal): Promise<AdminPage[]> {
      const result = await api.getCollection<AdminPage>(
        PAGE_COLLECTION,
        { search: term, itemsPerPage: PAGE_SEARCH_SIZE },
        { signal }
      );
      if (!signal?.aborted) found = new Map(result.members.map((page) => [page.id, page]));
      return result.members;
    },
    find: (id) => found.get(id),
  };
}

/**
 * Résultat de la recherche : titre, adresse dans la langue et statut
 * @param t
 * @param locale
 * @param page
 */
export function pageOption(t: Translator['t'], locale: string, page: AdminPage): ComboboxOption<number> {
  const slug = page.translations.find((translation) => translation.locale === locale)?.slug ?? '';
  return {
    value: page.id,
    label: page.title,
    description: pagePath(locale, page.category, slug),
    badge: pageStatusBadge(t, page),
  };
}
