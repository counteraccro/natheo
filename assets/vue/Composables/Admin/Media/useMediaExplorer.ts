/**
 * @author Gourdon Aymeric
 * @version 1.0
 * État de l'explorateur de la médiathèque : endroit affiché gardé dans l'adresse, dossiers et médias lus par l'API,
 * compteurs, « Afficher plus » et sélection
 */
import { computed, ref, shallowRef, watch, type ComputedRef, type Ref, type ShallowRef } from 'vue';
import { useRoute, useRouter, type LocationQuery, type LocationQueryRaw } from 'vue-router';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { folderKey, mediaKey, type MediaKey } from '@/vue/Composables/Admin/Media/mediaFormat';
import type { ApiClient, ApiQuery } from '@/vue/Composables/Global/Api/ApiClient';
import type { AdminMedia, AdminMediaFolder, AdminMediaType } from '@/ts/Admin/Api/AdminMedia.type';

export const MEDIA_COLLECTION = '/admin/medias';
export const FOLDER_COLLECTION = '/admin/media_folders';

/** Médias lus par page, « Afficher plus » ajoutant la suivante */
export const MEDIA_PAGE_SIZE = 24;

export type MediaSort = 'recent' | 'old' | 'az' | 'za' | 'size';
export type MediaView = 'grid' | 'list';

export const MEDIA_SORTS: MediaSort[] = ['recent', 'old', 'az', 'za', 'size'];

const ORDERS: Record<MediaSort, [string, 'asc' | 'desc']> = {
  recent: ['createdAt', 'desc'],
  old: ['createdAt', 'asc'],
  az: ['title', 'asc'],
  za: ['title', 'desc'],
  size: ['size', 'desc'],
};

/** Endroit affiché, lu dans l'adresse */
export interface MediaPlace {
  folder: number | null;
  search: string;
  type: AdminMediaType | '';
  sort: MediaSort;
  view: MediaView;
  trash: boolean;
  missingAlt: boolean;
  /** Média ouvert dans le panneau */
  media: number | null;
}

export interface MediaExplorerDeps {
  api: ApiClient;
  /** Adresse courante */
  query: () => LocationQuery;
  /** Remplace l'adresse (push : nouvelle entrée de l'historique) */
  navigate: (query: LocationQueryRaw, push: boolean) => void | Promise<unknown>;
  /** Accord avant de fermer un média modifié */
  confirmLeave: () => Promise<boolean>;
}

export interface MediaCounts {
  trash: number;
  missingAlt: number;
  /** Médias hors corbeille de toute la médiathèque */
  library: number;
}

export interface MediaExplorer {
  place: ComputedRef<MediaPlace>;
  /** Tous les dossiers hors corbeille, triés par nom */
  tree: ShallowRef<AdminMediaFolder[]>;
  folders: ShallowRef<AdminMediaFolder[]>;
  medias: ShallowRef<AdminMedia[]>;
  /** Médias de l'endroit, au-delà de ceux déjà lus */
  total: Ref<number>;
  hasMore: ComputedRef<boolean>;
  loading: Ref<boolean>;
  loadingMore: Ref<boolean>;
  counts: Ref<MediaCounts>;
  /** Dossier ouvert, null à la racine */
  currentFolder: ComputedRef<AdminMediaFolder | null>;
  selected: Ref<Set<MediaKey>>;
  /** Clés affichées, dans l'ordre de l'écran */
  visibleKeys: ComputedRef<MediaKey[]>;
  childrenOf(parent: number | null): AdminMediaFolder[];
  folderById(id: number): AdminMediaFolder | undefined;
  /** Dossier et ses descendants */
  subtreeIds(id: number): Set<number>;
  load(): Promise<void>;
  loadMore(): Promise<void>;
  /** Relit l'endroit, l'arbre et les compteurs sans fermer le panneau */
  refresh(): Promise<void>;
  go(change: Partial<MediaPlace>, push?: boolean): Promise<boolean>;
  openFolder(id: number | null): Promise<boolean>;
  openMedia(id: number | null): Promise<boolean>;
  /**
   * Coche ou décoche une clé ; avec range, toute la plage depuis la dernière clé cochée
   * @param key
   * @param checked
   * @param range
   */
  toggle(key: MediaKey, checked: boolean, range?: boolean): void;
  setSelection(keys: MediaKey[]): void;
  clearSelection(): void;
}

const one = (value: unknown): string => (Array.isArray(value) ? String(value[0] ?? '') : String(value ?? ''));
const idOf = (value: unknown): number | null => (/^\d+$/.test(one(value)) ? Number(one(value)) : null);

/**
 * Endroit décrit par l'adresse, valeurs inconnues ramenées à leur défaut
 * @param query
 */
export function placeFromQuery(query: LocationQuery): MediaPlace {
  const type = one(query.type);
  const sort = one(query.sort) as MediaSort;
  return {
    folder: idOf(query.folder),
    search: one(query.search).trim(),
    type: type === 'img' || type === 'video' || type === 'file' ? type : '',
    sort: MEDIA_SORTS.includes(sort) ? sort : 'recent',
    view: one(query.view) === 'list' ? 'list' : 'grid',
    trash: one(query.trash) === '1',
    missingAlt: one(query.alt) === '1',
    media: idOf(query.media),
  };
}

/**
 * Adresse de l'endroit, sans les valeurs par défaut
 * @param place
 */
export function placeToQuery(place: MediaPlace): LocationQueryRaw {
  const query: LocationQueryRaw = {};
  if (place.trash) {
    query.trash = '1';
  } else {
    if (place.search) query.search = place.search;
    else if (place.folder !== null) query.folder = String(place.folder);
    if (place.type) query.type = place.type;
    if (place.missingAlt) query.alt = '1';
    if (place.sort !== 'recent') query.sort = place.sort;
  }
  if (place.view !== 'grid') query.view = place.view;
  if (place.media !== null) query.media = String(place.media);
  return query;
}

/**
 * Crée l'explorateur
 * @param deps
 */
export function createMediaExplorer(deps: MediaExplorerDeps): MediaExplorer {
  const { api } = deps;
  const place = computed(() => placeFromQuery(deps.query()));
  const tree = shallowRef<AdminMediaFolder[]>([]);
  const folders = shallowRef<AdminMediaFolder[]>([]);
  const medias = shallowRef<AdminMedia[]>([]);
  const total = ref(0);
  const page = ref(1);
  const lastPage = ref(1);
  const loading = ref(false);
  const loadingMore = ref(false);
  const counts = ref<MediaCounts>({ trash: 0, missingAlt: 0, library: 0 });
  const selected = ref(new Set<MediaKey>());
  let lastChecked: MediaKey | null = null;
  // Une réponse arrivée après une navigation plus récente est ignorée
  let sequence = 0;

  const folderById = (id: number): AdminMediaFolder | undefined => tree.value.find((folder) => folder.id === id);
  const parentOf = (folder: AdminMediaFolder): number | null =>
    folder.folderPath[folder.folderPath.length - 1]?.id ?? null;
  const childrenOf = (parent: number | null): AdminMediaFolder[] =>
    tree.value.filter((folder) => parentOf(folder) === parent);
  const subtreeIds = (id: number): Set<number> =>
    new Set([id, ...tree.value.filter((folder) => folder.folderPath.some((item) => item.id === id)).map((f) => f.id)]);

  /** Filtres des médias de l'endroit, sans pagination */
  const mediaQuery = (current: MediaPlace): ApiQuery => {
    if (current.trash) return { trash: true, 'order[createdAt]': 'desc' };
    const [field, direction] = ORDERS[current.sort];
    return {
      search: current.search || undefined,
      folder: current.search ? undefined : (current.folder ?? undefined),
      type: current.type || undefined,
      missingAlt: current.missingAlt || undefined,
      [`order[${field}]`]: direction,
    };
  };

  const folderQuery = (current: MediaPlace): ApiQuery | null => {
    if (current.trash) return { trash: true };
    if (current.missingAlt || (current.search && current.type)) return null;
    if (current.search) return { search: current.search };
    return { parent: current.folder ?? undefined, 'order[name]': current.sort === 'za' ? 'desc' : 'asc' };
  };

  const totalOf = async (path: string, query: ApiQuery): Promise<number> =>
    (await api.getCollection(path, { ...query, itemsPerPage: 1 })).total;

  /** Tous les dossiers d'une collection, lus page par page */
  const allFolders = async (query: ApiQuery): Promise<AdminMediaFolder[]> => {
    const items: AdminMediaFolder[] = [];
    for (let current = 1, last = 1; current <= last; current++) {
      const result = await api.getCollection<AdminMediaFolder>(FOLDER_COLLECTION, {
        ...query,
        page: current,
        itemsPerPage: 100,
      });
      items.push(...result.members);
      last = result.lastPage;
    }
    return items;
  };

  const loadTree = async (ticket: number): Promise<void> => {
    const members = (await api.getCollection<AdminMediaFolder>(FOLDER_COLLECTION, { tree: true })).members;
    if (ticket === sequence) tree.value = members;
  };

  const loadCounts = async (current: MediaPlace, ticket: number): Promise<void> => {
    const [trashedMedias, trashedFolders, rootMedias, missingAlt] = await Promise.all([
      totalOf(MEDIA_COLLECTION, { trash: true }),
      totalOf(FOLDER_COLLECTION, { trash: true }),
      totalOf(MEDIA_COLLECTION, {}),
      current.trash
        ? Promise.resolve(0)
        : totalOf(MEDIA_COLLECTION, {
            search: current.search || undefined,
            folder: current.search ? undefined : (current.folder ?? undefined),
            missingAlt: true,
          }),
    ]);
    if (ticket !== sequence) return;
    const inFolders = childrenOf(null).reduce((sum, folder) => sum + folder.mediaCount, 0);
    counts.value = { trash: trashedMedias + trashedFolders, missingAlt, library: rootMedias + inFolders };
  };

  const loadPlace = async (current: MediaPlace, ticket: number): Promise<void> => {
    const query = folderQuery(current);
    const [folderItems, mediaPage] = await Promise.all([
      query === null ? Promise.resolve([]) : allFolders(query),
      api.getCollection<AdminMedia>(MEDIA_COLLECTION, {
        ...mediaQuery(current),
        page: 1,
        itemsPerPage: MEDIA_PAGE_SIZE,
      }),
    ]);
    if (ticket !== sequence) return;
    folders.value = folderItems;
    medias.value = mediaPage.members;
    total.value = mediaPage.total;
    page.value = 1;
    lastPage.value = mediaPage.lastPage;
  };

  /** Relit l'endroit ; arbre, page et compteurs d'une lecture dépassée sont ignorés */
  const read = async (ticket: number): Promise<void> => {
    const current = place.value;
    await loadTree(ticket);
    if (ticket !== sequence) return;
    await Promise.all([loadPlace(current, ticket), loadCounts(current, ticket)]);
  };

  const load = async (): Promise<void> => {
    const ticket = ++sequence;
    loading.value = true;
    try {
      await read(ticket);
    } finally {
      if (ticket === sequence) loading.value = false;
    }
  };

  const refresh = (): Promise<void> => read(++sequence);

  const loadMore = async (): Promise<void> => {
    if (page.value >= lastPage.value || loadingMore.value) return;
    const ticket = sequence;
    loadingMore.value = true;
    try {
      const next = await api.getCollection<AdminMedia>(MEDIA_COLLECTION, {
        ...mediaQuery(place.value),
        page: page.value + 1,
        itemsPerPage: MEDIA_PAGE_SIZE,
      });
      if (ticket !== sequence) return;
      const known = new Set(medias.value.map((media) => media.id));
      medias.value = [...medias.value, ...next.members.filter((media) => !known.has(media.id))];
      page.value = next.page;
      lastPage.value = next.lastPage;
      total.value = next.total;
    } finally {
      loadingMore.value = false;
    }
  };

  const go = async (change: Partial<MediaPlace>, push: boolean = false): Promise<boolean> => {
    const next = { ...place.value, ...change };
    const closes = place.value.media !== null && next.media !== place.value.media;
    if (closes && !(await deps.confirmLeave())) return false;
    await deps.navigate(placeToQuery(next), push);
    return true;
  };

  const visibleKeys = computed<MediaKey[]>(() => [
    ...folders.value.map((folder) => folderKey(folder.id)),
    ...medias.value.map((media) => mediaKey(media.id)),
  ]);

  const clearSelection = (): void => {
    selected.value = new Set();
    lastChecked = null;
  };

  // Un autre endroit repart d'une sélection vide et de sa première page
  watch(
    () => JSON.stringify({ ...placeToQuery({ ...place.value, media: null, view: 'grid' }) }),
    () => {
      clearSelection();
      void load();
    }
  );

  return {
    place,
    tree,
    folders,
    medias,
    total,
    hasMore: computed(() => page.value < lastPage.value),
    loading,
    loadingMore,
    counts,
    currentFolder: computed(() => (place.value.folder === null ? null : (folderById(place.value.folder) ?? null))),
    selected,
    visibleKeys,
    childrenOf,
    folderById,
    subtreeIds,
    load,
    loadMore,
    refresh,
    go,
    openFolder: (id: number | null) =>
      go({ folder: id, search: '', trash: false, missingAlt: false, media: null }, true),
    openMedia: (id: number | null) => go({ media: id }, id !== null),
    toggle(key: MediaKey, checked: boolean, range: boolean = false): void {
      const next = new Set(selected.value);
      const order = visibleKeys.value;
      const from = lastChecked === null ? -1 : order.indexOf(lastChecked);
      const to = order.indexOf(key);
      if (range && from >= 0 && to >= 0 && from !== to) {
        order.slice(Math.min(from, to), Math.max(from, to) + 1).forEach((candidate) => next.add(candidate));
      } else if (checked) {
        next.add(key);
      } else {
        next.delete(key);
      }
      lastChecked = key;
      selected.value = next;
    },
    setSelection(keys: MediaKey[]): void {
      selected.value = new Set(keys);
    },
    clearSelection,
  };
}

/**
 * Explorateur de l'écran, l'endroit étant lu dans l'adresse de la route
 */
export function useMediaExplorer(): MediaExplorer {
  const route = useRoute();
  const router = useRouter();
  const { api, leave } = useAdminContext();
  return createMediaExplorer({
    api,
    query: () => route.query,
    navigate: (query, push) => (push ? router.push({ query }) : router.replace({ query })),
    confirmLeave: () => leave.confirmLeave(),
  });
}
