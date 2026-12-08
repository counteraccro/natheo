/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Recherche globale : terme, type et page lus dans l'adresse, trois premiers résultats et nombre de chaque type visible,
 * résultats paginés du type choisi
 */
import { computed, ref, shallowRef, watch, type ComputedRef, type Ref, type ShallowRef } from 'vue';
import { useRoute, useRouter, type RouteLocationRaw } from 'vue-router';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import type { AdminSearchResult, AdminSearchType } from '@/ts/Admin/Api/AdminSearchResult.type';

/** Résultats d'un type montrés dans la vue « Tout » */
export const SEARCH_PREVIEW = 3;

/** Longueurs du terme acceptées par l'API */
export const SEARCH_MIN_LENGTH = 2;
export const SEARCH_MAX_LENGTH = 100;

export interface SearchTypeView {
  type: AdminSearchType;
  /** Libellé de la pastille et du groupe */
  label: string;
  /** Lien « Voir les n … » d'un groupe */
  more: string;
}

/** Types dans l'ordre des pastilles ; l'identifiant du type est celui de son module */
export const SEARCH_TYPES: SearchTypeView[] = [
  { type: 'page', label: t('global_search.screen.type_page'), more: t('global_search.screen.more_page') },
  { type: 'menu', label: t('global_search.screen.type_menu'), more: t('global_search.screen.more_menu') },
  { type: 'faq', label: t('global_search.screen.type_faq'), more: t('global_search.screen.more_faq') },
  { type: 'tag', label: t('global_search.screen.type_tag'), more: t('global_search.screen.more_tag') },
  { type: 'user', label: t('global_search.screen.type_user'), more: t('global_search.screen.more_user') },
  { type: 'comment', label: t('global_search.screen.type_comment'), more: t('global_search.screen.more_comment') },
  { type: 'media', label: t('global_search.screen.type_media'), more: t('global_search.screen.more_media') },
];

/** Écran d'un résultat dans l'application, par type */
const ITEM_ROUTES: Record<Exclude<AdminSearchType, 'media'>, string> = {
  page: 'page_edit',
  menu: 'menu_edit',
  faq: 'faq_edit',
  tag: 'tag_edit',
  comment: 'comment_edit',
  user: 'user_edit',
};

export interface SearchGroup {
  view: SearchTypeView;
  total: number;
  items: AdminSearchResult[];
}

export interface GlobalSearch {
  /** Terme de l'adresse */
  term: ComputedRef<string>;
  /** Type choisi, null pour la vue « Tout » */
  type: ComputedRef<AdminSearchType | null>;
  page: ComputedRef<number>;
  tooShort: ComputedRef<boolean>;
  loading: Ref<boolean>;
  /** Types visibles qui ont des résultats, avec leurs premiers résultats */
  hits: ComputedRef<SearchGroup[]>;
  /** Types visibles sans résultat */
  misses: ComputedRef<SearchTypeView[]>;
  /** Libellés des types sans résultat, à la suite */
  missesText: ComputedRef<string>;
  total: ComputedRef<number>;
  /** Résultats de la page du type choisi */
  list: ShallowRef<AdminSearchResult[]>;
  /** Groupes affichés : un par type dans la vue « Tout », le type choisi sinon */
  shown: ComputedRef<SearchGroup[]>;
  lastPage: ComputedRef<number>;
  submit(term: string): Promise<void>;
  setType(type: AdminSearchType | null): Promise<void>;
  setPage(page: number): Promise<void>;
  /** Écran d'un résultat : route de l'application, ou adresse d'une page qui n'y est pas encore */
  linkOf(result: AdminSearchResult): RouteLocationRaw | string;
  /** Tracé de l'icône du module d'un type, lu dans le menu */
  iconOf(type: AdminSearchType): string | undefined;
  viewOf(type: AdminSearchType): SearchTypeView;
}

/**
 * Recherche de l'écran
 */
export function useGlobalSearch(): GlobalSearch {
  const { api, menu, bootstrap, t: translate } = useAdminContext();
  const route = useRoute();
  const router = useRouter();
  const perPage = bootstrap.options.itemsPerPage;

  const text = (value: unknown): string => (typeof value === 'string' ? value : '');
  const visibleTypes = computed(() => SEARCH_TYPES.filter((view) => menu.isModuleVisible(view.type)));
  const term = computed(() => text(route.query.q).trim().slice(0, SEARCH_MAX_LENGTH));
  const type = computed(() => visibleTypes.value.find((view) => view.type === text(route.query.type))?.type ?? null);
  const page = computed(() => Math.max(1, Number.parseInt(text(route.query.page), 10) || 1));
  const tooShort = computed(() => term.value.length < SEARCH_MIN_LENGTH);

  const groups = shallowRef<SearchGroup[]>([]);
  const list = shallowRef<AdminSearchResult[]>([]);
  const listTotal = ref(0);
  const loading = ref(false);
  let summaryRequest = 0;
  let listRequest = 0;

  const fetchType = (searched: AdminSearchType, query: Record<string, number>) =>
    api.getCollection<AdminSearchResult>('/admin/search_results', { q: term.value, type: searched, ...query });

  const loadSummary = async (): Promise<void> => {
    const current = ++summaryRequest;
    if (tooShort.value) {
      groups.value = [];
      return;
    }
    loading.value = true;
    const results = await Promise.all(
      visibleTypes.value.map(async (view) => {
        try {
          const result = await fetchType(view.type, { itemsPerPage: SEARCH_PREVIEW });
          return { view, total: result.total, items: result.members };
        } catch {
          return { view, total: 0, items: [] };
        }
      })
    );
    if (current !== summaryRequest) return;
    groups.value = results;
    loading.value = false;
  };

  const loadList = async (): Promise<void> => {
    const current = ++listRequest;
    if (tooShort.value || type.value === null) {
      list.value = [];
      listTotal.value = 0;
      return;
    }
    try {
      const result = await fetchType(type.value, { itemsPerPage: perPage, page: page.value });
      if (current !== listRequest) return;
      list.value = result.members;
      listTotal.value = result.total;
    } catch {
      if (current === listRequest) list.value = [];
    }
  };

  watch(term, () => void loadSummary(), { immediate: true });
  watch([term, type, page], () => void loadList(), { immediate: true });

  const hits = computed(() => groups.value.filter((group) => group.total > 0));
  const misses = computed(() => groups.value.filter((group) => group.total === 0).map((group) => group.view));

  const go = (query: Record<string, string | undefined>) =>
    router.replace({ name: route.name ?? undefined, query: { q: term.value, ...query } }).then(() => undefined);

  return {
    term,
    type,
    page,
    tooShort,
    loading,
    hits,
    misses,
    missesText: computed(() => misses.value.map((view) => translate(view.label)).join(', ')),
    total: computed(() => groups.value.reduce((sum, group) => sum + group.total, 0)),
    list,
    shown: computed(() => {
      if (type.value === null) return hits.value;
      const group = hits.value.find((hit) => hit.view.type === type.value);
      return group ? [{ ...group, items: list.value }] : [];
    }),
    lastPage: computed(() => Math.max(1, Math.ceil(listTotal.value / perPage))),
    async submit(searched: string): Promise<void> {
      const q = searched.trim();
      if (q !== term.value) await router.push({ name: route.name ?? undefined, query: { q } });
    },
    setType: (searched) => go({ type: searched ?? undefined }),
    setPage: (target) => go({ type: type.value ?? undefined, page: target > 1 ? String(target) : undefined }),
    linkOf(result: AdminSearchResult): RouteLocationRaw | string {
      if (result.type === 'media') return { name: 'media', query: { media: String(result.id) } };
      const name = ITEM_ROUTES[result.type];
      // Utilisateurs : écran Twig tant que leur module n'est pas dans l'application
      if (result.type === 'user' && !router.hasRoute(name)) {
        return bootstrap.urls.userEdit?.replace(/\/0$/, `/${result.id}`) ?? '#';
      }
      return { name, params: { id: result.id } };
    },
    iconOf(searched: AdminSearchType): string | undefined {
      return menu.items.value.find((item) => item.module === searched && item.icon !== '')?.icon;
    },
    viewOf(searched: AdminSearchType): SearchTypeView {
      return SEARCH_TYPES.find((view) => view.type === searched) as SearchTypeView;
    },
  };
}
