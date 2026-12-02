/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Pages qui affichent un menu, dans son formulaire : rattacher, détacher, raisons des refus et pages qui quittent un
 * autre menu de la même position ; enregistrées avec le menu
 */
import { computed, ref, type ComputedRef, type Ref } from 'vue';
import { pagePath, pageStatusBadge } from '@/vue/Composables/Admin/Menu/menuPageStatus';
import type { ComboboxOption } from '@/ts/Admin/Ui/Form/UiCombobox.type';
import type { Translator } from '@/vue/Composables/Admin/useTranslate';
import type { AdminMenuMovedPage, AdminMenuPage } from '@/ts/Admin/Api/AdminMenu.type';
import type { AdminPage, AdminPageMenuLock } from '@/ts/Admin/Api/AdminPage.type';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';

/** Collection des pages */
export const PAGE_COLLECTION = '/admin/pages';
/** Nombre de résultats de la recherche d'une page */
const SEARCH_SIZE = 8;

/**
 * Raison pour laquelle l'utilisateur ne peut pas rattacher ou détacher la page
 * @param t
 * @param lock
 */
export function lockReason(t: Translator['t'], lock: AdminPageMenuLock): string {
  switch (lock) {
    case 'forbidden':
      return t('menu.pages.lock_forbidden');
    case 'archived':
      return t('menu.pages.lock_archived');
    case 'pending':
      return t('menu.pages.lock_pending');
    case 'validation':
      return t('menu.pages.lock_validation');
  }
}

/**
 * Autre menu de la même position affiché par la page, qu'elle quittera pour ce menu
 * @param page
 * @param menuId
 * @param position position du menu dans le formulaire
 */
export const otherMenuOf = (page: AdminPage, menuId: number | undefined, position: string | undefined) =>
  page.menus.find((menu) => menu.id !== menuId && menu.position === position) ?? null;

export interface MenuPagesDeps {
  api: ApiClient;
  t: Translator['t'];
  locale: string;
  /** Pages du formulaire */
  pages: () => AdminMenuPage[];
  setPages: (pages: AdminMenuPage[]) => void;
  menuId: () => number | undefined;
  position: () => string | undefined;
}

export interface MenuPages {
  /** Nom du menu quitté par chaque page rattachée depuis le dernier enregistrement */
  leaving: Ref<Map<number, string>>;
  ids: ComputedRef<Set<number>>;
  /** Résultats de la recherche : pages déjà rattachées exclues, pages refusées non sélectionnables */
  search(term: string): Promise<ComboboxOption<number>[]>;
  /** Rattache une page trouvée par la dernière recherche */
  attach(id: number): void;
  detach(id: number): void;
  /** Après un enregistrement : oublie les menus quittés et donne le message des pages déplacées, null sans page */
  saved(moved: AdminMenuMovedPage[] | undefined): { title: string; text: string } | null;
}

/**
 * Crée l'état des pages du menu
 * @param deps
 */
export function createMenuPages(deps: MenuPagesDeps): MenuPages {
  const { api, t, locale } = deps;
  const leaving = ref(new Map<number, string>());
  const found = new Map<number, AdminPage>();
  const ids = computed(() => new Set(deps.pages().map((page) => page.id)));

  return {
    leaving,
    ids,
    async search(term): Promise<ComboboxOption<number>[]> {
      const result = await api.getCollection<AdminPage>(PAGE_COLLECTION, { search: term, itemsPerPage: SEARCH_SIZE });
      found.clear();
      return result.members
        .filter((page) => !ids.value.has(page.id))
        .map((page) => {
          found.set(page.id, page);
          const other = otherMenuOf(page, deps.menuId(), deps.position());
          const slug = page.translations.find((translation) => translation.locale === locale)?.slug ?? '';
          return {
            value: page.id,
            label: page.title,
            description: pagePath(locale, page.category, slug),
            badge: pageStatusBadge(t, page),
            disabled: page.menuLock !== null,
            note:
              page.menuLock !== null
                ? lockReason(t, page.menuLock)
                : other
                  ? t('menu.pages.other_menu', { name: other.name })
                  : undefined,
          };
        })
        .sort((a, b) => Number(a.disabled) - Number(b.disabled));
    },
    attach(id): void {
      const page = found.get(id);
      if (!page || page.menuLock !== null || ids.value.has(id)) return;
      const other = otherMenuOf(page, deps.menuId(), deps.position());
      if (other) leaving.value.set(id, other.name);
      deps.setPages([
        ...deps.pages(),
        {
          id: page.id,
          title: page.title,
          status: page.status,
          disabled: page.disabled,
          permissions: page.permissions,
          menuLock: null,
        },
      ]);
    },
    detach(id): void {
      leaving.value.delete(id);
      deps.setPages(deps.pages().filter((page) => page.id !== id));
    },
    saved(moved): { title: string; text: string } | null {
      leaving.value.clear();
      if (!moved?.length) return null;
      return {
        title: t('menu.notify.pages_moved', { count: moved.length }),
        text: moved.map((page) => t('menu.notify.page_moved', { title: page.title, menu: page.menu.name })).join(' '),
      };
    },
  };
}
