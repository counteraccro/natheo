/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Recherche d'une page du site par les autres modules (menus, liens de Natheo-Editor) et titres des pages
 * désignées par leur identifiant
 */
import type { EditorContext } from '@/vue/Composables/Admin/useAdminContext';
import type { AdminPage } from '@/ts/Admin/Api/AdminPage.type';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';

/** Collection des pages */
export const PAGE_COLLECTION = '/admin/pages';
/** Opération de la recherche, sans laquelle elle est masquée */
export const PAGE_SEARCH_OPERATION = 'admin_page_get_collection';
/** Opération de la lecture d'une page */
export const PAGE_READ_OPERATION = 'admin_page_get';
/** Nombre de résultats */
export const PAGE_SEARCH_SIZE = 8;

export interface PageSearch {
  /** Pages trouvées ; une recherche abandonnée ne remplace pas celles de la précédente */
  search(term: string, signal?: AbortSignal): Promise<AdminPage[]>;
  /** Page de la dernière recherche retenue */
  find(id: number): AdminPage | undefined;
}

export interface PageTitles {
  /** Titre d'une page déjà lue, undefined sinon */
  get(id: number): string | undefined;
  /** Lit les pages pas encore demandées ; une page introuvable n'est pas redemandée */
  load(ids: number[]): Promise<void>;
}

/**
 * Recherche proposée : module Pages visible et liste des pages permise
 * @param context
 */
export function canSearchPages(context: EditorContext | null): boolean {
  return context !== null && context.menu.isModuleVisible('page') && context.can.canOperation(PAGE_SEARCH_OPERATION);
}

/**
 * Crée la recherche
 * @param api
 */
export function createPageSearch(api: ApiClient): PageSearch {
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
 * Crée le cache des titres, lus page par page
 * @param api
 */
export function createPageTitles(api: ApiClient): PageTitles {
  const titles = new Map<number, string>();
  const requested = new Set<number>();

  return {
    get: (id) => titles.get(id),
    async load(ids): Promise<void> {
      const missing = [...new Set(ids)].filter((id) => !requested.has(id));
      missing.forEach((id) => requested.add(id));
      await Promise.all(
        missing.map((id) =>
          api
            .get<AdminPage>(`${PAGE_COLLECTION}/${id}`)
            .then((page) => void titles.set(id, page.title))
            .catch(() => undefined)
        )
      );
    },
  };
}
