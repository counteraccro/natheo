/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Arbre des éléments d'un menu dans son formulaire : déplacements, masquages et suppressions enregistrés aussitôt
 * (arbre relu après chaque écriture), une ligne ouverte à la fois pour modifier ou ajouter un élément
 */
import { computed, getCurrentInstance, onBeforeUnmount, ref, shallowRef, toRaw, type Ref, type ShallowRef } from 'vue';
import { notify } from '@/vue/Composables/Global/toast';
import { ApiError } from '@/vue/Composables/Global/Api/ApiError';
import { leaveGuard } from '@/vue/Composables/Admin/leaveGuard';
import { createAdminResource, type AdminResource } from '@/vue/Composables/Admin/useAdminResource';
import { notifyResourceChange } from '@/vue/Composables/Admin/Screen/resourceChanges';
import { useAdminContext } from '@/vue/Composables/Admin/useAdminContext';
import { useConfirm, type ConfirmRequest } from '@/vue/Composables/Admin/useConfirm';
import { useCan } from '@/vue/Composables/Admin/useCan';
import { allowsElementLayout } from '@/vue/Composables/Admin/Menu/menuLayouts';
import { PAGE_COLLECTION, PAGE_SEARCH_OPERATION } from '@/vue/Composables/Admin/Menu/menuPageSearch';
import type { ApiClient } from '@/vue/Composables/Global/Api/ApiClient';
import type { Translator } from '@/vue/Composables/Admin/useTranslate';
import type {
  AdminMenu,
  AdminMenuElement,
  AdminMenuElementLink,
  AdminMenuElementPage,
  AdminMenuElementTranslation,
  AdminMenuTreeElement,
} from '@/ts/Admin/Api/AdminMenu.type';
import type { AdminPage } from '@/ts/Admin/Api/AdminPage.type';
import type { MenuType } from '@/ts/Front/Api/Menu.type';

/** Collection des menus, annoncée après chaque écriture pour la liste voisine et l'aperçu */
export const MENU_RESOURCE = '/admin/menus';
const ELEMENT_RESOURCE = '/admin/menu_elements';
/** Clé de la ligne ouverte dans le suivi du départ */
export const MENU_LINE_LEAVE_KEY = 'menu_tree_line';

/** Destination d'un élément choisie dans la ligne ouverte */
export type MenuElementMode = AdminMenuElementLink;

/** Place d'un dépôt par rapport à la ligne survolée */
export type MenuDropPlace = 'before' | 'after' | 'into';

/** Ligne ouverte : élément existant, ou nouveau (id null) sous parentId */
export interface MenuTreeLine {
  id: number | null;
  parentId: number | null;
  resource: AdminResource<AdminMenuElement>;
  mode: Ref<MenuElementMode>;
}

/** Élément trouvé dans l'arbre, avec son niveau */
export interface MenuTreeLocation {
  element: AdminMenuTreeElement;
  parent: AdminMenuTreeElement | null;
  siblings: AdminMenuTreeElement[];
  index: number;
  depth: number;
}

/** Nouvelle place d'un élément : parent (null au premier niveau) et position à partir de 1 */
export interface MenuTreePlacement {
  parentId: number | null;
  position: number;
}

/**
 * Nombre d'éléments, sous-éléments compris
 * @param list
 */
export const countElements = (list: AdminMenuTreeElement[]): number =>
  list.reduce((count, element) => count + 1 + countElements(element.children), 0);

/**
 * Élément id dans list, à toute profondeur
 * @param list
 * @param id
 * @param parent
 * @param depth
 */
export function findElement(
  list: AdminMenuTreeElement[],
  id: number,
  parent: AdminMenuTreeElement | null = null,
  depth = 0
): MenuTreeLocation | null {
  for (const [index, element] of list.entries()) {
    if (element.id === id) return { element, parent, siblings: list, index, depth };
    const found = findElement(element.children, id, element, depth + 1);
    if (found) return found;
  }
  return null;
}

/**
 * Indique si id est un descendant de element
 * @param element
 * @param id
 */
export const containsElement = (element: AdminMenuTreeElement, id: number): boolean =>
  element.children.some((child) => child.id === id || containsElement(child, id));

/**
 * Place de l'élément déposé avant, après ou dans la ligne survolée ; null quand le dépôt est impossible (sur
 * lui-même ou dans un de ses descendants)
 * @param list arbre
 * @param dragId élément déplacé
 * @param targetId ligne survolée
 * @param place
 */
export function dropPlacement(
  list: AdminMenuTreeElement[],
  dragId: number,
  targetId: number,
  place: MenuDropPlace
): MenuTreePlacement | null {
  const dragged = findElement(list, dragId);
  const target = findElement(list, targetId);
  if (!dragged || !target || dragId === targetId || containsElement(dragged.element, targetId)) return null;
  if (place === 'into') {
    const children = target.element.children.filter((child) => child.id !== dragId);
    return { parentId: targetId, position: children.length + 1 };
  }
  const siblings = target.siblings.filter((sibling) => sibling.id !== dragId);
  const index = siblings.findIndex((sibling) => sibling.id === targetId);
  return { parentId: target.parent?.id ?? null, position: index + (place === 'after' ? 2 : 1) };
}

/**
 * Parents possibles d'un élément, dans l'ordre de l'arbre : tous sauf lui et ses descendants
 * @param list
 * @param id
 * @param depth
 */
export function moveTargets(
  list: AdminMenuTreeElement[],
  id: number,
  depth = 0
): { element: AdminMenuTreeElement; depth: number }[] {
  return list
    .filter((element) => element.id !== id)
    .flatMap((element) => [{ element, depth }, ...moveTargets(element.children, id, depth + 1)]);
}

export interface MenuTreeDeps {
  api: ApiClient;
  t: Translator['t'];
  confirm: (request: ConfirmRequest) => Promise<boolean>;
  menuId: number;
  /** Préfixe des IRI (/api/v2) */
  apiPrefix: string;
  locales: string[];
  /** Ressource du formulaire du menu, qui ignore les écritures annoncées par l'arbre */
  source: object;
  /** Type du menu, qui dit si la mise en page du sous-menu se choisit */
  menuType: () => string | undefined;
  /** Menu relu après une écriture de l'arbre, pour ses compteurs et sa date dans le formulaire */
  onMenuRead?: (menu: AdminMenu) => void;
  /** Une page du site se cherche ; sans elle, un nouvel élément est un lien externe */
  canPickPage?: boolean;
}

export interface MenuTree {
  elements: Ref<AdminMenuTreeElement[]>;
  count: Ref<number>;
  /** Écriture de l'arbre en cours */
  busy: Ref<boolean>;
  /** Heure de la dernière écriture réussie */
  savedAt: Ref<Date | null>;
  line: ShallowRef<MenuTreeLine | null>;
  lineDirty: Ref<boolean>;
  /**
   * La ligne ouverte ouvre un sous-menu dont elle choisit la mise en page : premier niveau avec sous-éléments, type
   * du menu qui l'admet
   */
  lineLayout: Ref<boolean>;
  /** Type du menu */
  menuType: Ref<MenuType | undefined>;
  /** Remplace l'arbre, à la lecture du menu */
  setElements(elements: AdminMenuTreeElement[]): void;
  reload(): Promise<void>;
  find(id: number): MenuTreeLocation | null;
  /** Range l'élément sous parentId (null au premier niveau) à position */
  move(element: AdminMenuTreeElement, placement: MenuTreePlacement): Promise<void>;
  /** Range l'élément juste après son parent */
  outdent(element: AdminMenuTreeElement): Promise<void>;
  toggle(element: AdminMenuTreeElement): Promise<void>;
  remove(element: AdminMenuTreeElement): Promise<void>;
  /** Ouvre un élément ; false si l'utilisateur garde la ligne modifiée */
  openElement(element: AdminMenuTreeElement): Promise<boolean>;
  /** Ouvre un nouvel élément sous parentId (null au premier niveau) */
  openNew(parentId: number | null): Promise<boolean>;
  /** Change la destination de la ligne ; la page ou les adresses quittées reviennent avec elle */
  setMode(mode: MenuElementMode): void;
  /** Page choisie pour la ligne, dont le titre remplit les libellés vides */
  selectPage(page: AdminPage): void;
  reloadLine(): Promise<void>;
  cancelLine(): Promise<void>;
  saveLine(): Promise<void>;
  dispose(): void;
}

/**
 * Crée l'arbre
 * @param deps
 * @param initial éléments lus avec le menu
 */
export function createMenuTree(deps: MenuTreeDeps, initial: AdminMenuTreeElement[]): MenuTree {
  const { api, t, confirm, menuId, apiPrefix, locales, source, menuType, onMenuRead } = deps;
  const newLink: MenuElementMode = deps.canPickPage === false ? 'url' : 'page';
  const elements = ref<AdminMenuTreeElement[]>(initial);
  const busy = ref(false);
  const savedAt = ref<Date | null>(null);
  const line = shallowRef<MenuTreeLine | null>(null);
  // Contenu de la ligne tel que lu, pour reprendre la nouvelle version tant qu'il n'a pas changé ailleurs
  let lineContent: string | null = null;
  // Page retirée par le passage au lien externe, rendue au retour sur « Page du site »
  let stashedPage: AdminMenuElementPage | null = null;

  const iri = (collection: string, id: number): string => `${apiPrefix}${collection}/${id}`;
  const find = (id: number): MenuTreeLocation | null => findElement(elements.value, id);
  const contentOf = (data: Partial<AdminMenuElement> | null | undefined): string =>
    JSON.stringify([
      data?.link ?? null,
      data?.translations ?? null,
      data?.page?.id ?? null,
      data?.target ?? null,
      data?.layout ?? null,
    ]);

  const reload = async (): Promise<void> => {
    const menu = await api.get<AdminMenu>(`${MENU_RESOURCE}/${menuId}`);
    elements.value = menu.elements ?? [];
    onMenuRead?.(menu);
  };

  /** Reprend position, statut et version de la ligne ouverte depuis l'arbre relu */
  const refreshLine = (): void => {
    const current = line.value;
    const data = current?.resource.data.value;
    if (!current || !data || current.id === null || current.resource.conflict.value) return;
    const fresh = find(current.id)?.element;
    if (!fresh || contentOf(fresh) !== lineContent) return;
    const wasDirty = leaveGuard.isDirty(MENU_LINE_LEAVE_KEY);
    data.position = fresh.position;
    data.disabled = fresh.disabled;
    current.resource.etag.value = fresh.version;
    if (!wasDirty) leaveGuard.commit(MENU_LINE_LEAVE_KEY);
  };

  /** Écriture puis relecture de l'arbre, notification et annonce à la liste */
  const run = async (write: () => Promise<unknown>, message: () => string): Promise<boolean> => {
    busy.value = true;
    try {
      await write();
      await reload();
      refreshLine();
      savedAt.value = new Date();
      notifyResourceChange(MENU_RESOURCE, { ids: [menuId], source });
      notify('success', message());
      return true;
    } catch (caught) {
      const error = caught instanceof ApiError ? caught : ApiError.fromNetwork(caught);
      notify('danger', error.title, error.detail ?? undefined);
      await reload().catch(() => undefined);
      return false;
    } finally {
      busy.value = false;
    }
  };

  const closeLine = (): void => {
    line.value?.resource.dispose();
    line.value = null;
    lineContent = null;
    stashedPage = null;
  };

  const lineDirty = computed(() => line.value !== null && leaveGuard.isDirty(MENU_LINE_LEAVE_KEY));
  const lineLayout = computed(() => {
    const current = line.value;
    if (!current || current.id === null || current.parentId !== null || !allowsElementLayout(menuType())) {
      return false;
    }
    return (find(current.id)?.element.children.length ?? 0) > 0;
  });

  /** Ferme la ligne ouverte ; false si elle est modifiée et que l'utilisateur la garde */
  const releaseLine = async (): Promise<boolean> => {
    if (line.value === null) return true;
    if (leaveGuard.isDirty(MENU_LINE_LEAVE_KEY)) {
      const confirmed = await confirm({
        title: t('menu.dialog.leave_title'),
        message: t('menu.dialog.leave_text'),
        tone: 'danger',
        confirmLabel: t('menu.dialog.leave_confirm'),
      });
      if (!confirmed) return false;
    }
    closeLine();
    return true;
  };

  /** Une traduction par langue du site, dans leur ordre */
  const allLocales = (rows: AdminMenuElementTranslation[]): AdminMenuElementTranslation[] =>
    locales.map((locale) => {
      const row = rows.find((candidate) => candidate.locale === locale);
      return row ? { ...row } : { locale, label: '', url: null };
    });

  const open = async (
    id: number | null,
    parentId: number | null,
    seed: AdminMenuTreeElement | null
  ): Promise<boolean> => {
    if (!(await releaseLine())) return false;
    const resource = createAdminResource<AdminMenuElement>(api, t, ELEMENT_RESOURCE, id, {
      initial: () => ({
        '@id': '',
        id: 0,
        position: 0,
        disabled: false,
        target: '_self',
        layout: null,
        link: newLink,
        label: '',
        translations: allLocales([]),
        page: null,
      }),
      seed: seed
        ? () => {
            const { children: _children, version, ...fields } = seed;
            const data: AdminMenuElement = {
              ...fields,
              translations: allLocales(fields.translations),
              page: fields.page ? structuredClone(toRaw(fields.page)) : null,
            };
            return { data, etag: version };
          }
        : undefined,
      leaveKey: MENU_LINE_LEAVE_KEY,
    });
    line.value = { id, parentId, resource, mode: ref(seed?.link ?? newLink) };
    await resource.load();
    lineContent = contentOf(resource.data.value);
    return true;
  };

  /** Libellé d'un élément dans les messages */
  const labelOf = (element: AdminMenuTreeElement | null | undefined): string => element?.label ?? '';

  const tree: MenuTree = {
    elements,
    count: computed(() => countElements(elements.value)),
    busy,
    savedAt,
    line,
    lineDirty,
    lineLayout,
    menuType: computed(() => menuType() as MenuType | undefined),
    find,
    reload,
    setElements(list: AdminMenuTreeElement[]): void {
      elements.value = list;
      refreshLine();
    },

    async move(element, placement): Promise<void> {
      const from = find(element.id);
      if (!from) return;
      const fromParentId = from.parent?.id ?? null;
      const changesParent = fromParentId !== placement.parentId;
      if (!changesParent && placement.position === element.position) return;
      const parent = placement.parentId === null ? null : (find(placement.parentId)?.element ?? null);
      if (placement.parentId !== null && parent === null) return;
      // Ordre affiché tout de suite, l'arbre relu le confirme
      from.siblings.splice(from.index, 1);
      const target = parent ? parent.children : elements.value;
      target.splice(Math.max(0, Math.min(placement.position - 1, target.length)), 0, element);
      from.siblings.forEach((sibling, index) => (sibling.position = index + 1));
      target.forEach((sibling, index) => (sibling.position = index + 1));
      const body = changesParent
        ? {
            parent: placement.parentId === null ? null : iri(ELEMENT_RESOURCE, placement.parentId),
            position: placement.position,
          }
        : { position: placement.position };
      await run(
        () => api.patch(element['@id'], body),
        () => {
          if (!changesParent) return t('menu.notify.element_moved', { position: placement.position });
          return parent
            ? t('menu.notify.element_moved_into', { label: labelOf(parent) })
            : t('menu.notify.element_moved_root');
        }
      );
    },

    async outdent(element): Promise<void> {
      const parent = find(element.id)?.parent;
      if (!parent) return;
      const grandParent = find(parent.id)?.parent ?? null;
      await tree.move(element, { parentId: grandParent?.id ?? null, position: parent.position + 1 });
    },

    async toggle(element): Promise<void> {
      const disabled = !element.disabled;
      const count = countElements(element.children);
      await run(
        () => api.patch(element['@id'], { disabled }),
        () => (disabled ? t('menu.notify.element_hidden', { count }) : t('menu.notify.element_shown'))
      );
    },

    async remove(element): Promise<void> {
      const count = countElements(element.children);
      const confirmed = await confirm({
        title: t('menu.dialog.element_delete_title'),
        message: t('menu.dialog.element_delete_text', { label: labelOf(element), count }),
        tone: 'danger',
        icon: 'trash',
        confirmLabel: t('menu.dialog.element_delete_confirm'),
        confirmIcon: 'trash',
      });
      if (!confirmed) return;
      const current = line.value;
      const concerned =
        current !== null &&
        ((current.id !== null && (current.id === element.id || containsElement(element, current.id))) ||
          (current.id === null &&
            current.parentId !== null &&
            (current.parentId === element.id || containsElement(element, current.parentId))));
      if (concerned) closeLine();
      await run(
        () => api.delete(element['@id']),
        () => t('menu.notify.element_deleted', { count })
      );
    },

    openElement(element): Promise<boolean> {
      return open(element.id, find(element.id)?.parent?.id ?? null, element);
    },

    openNew(parentId): Promise<boolean> {
      return open(null, parentId, null);
    },

    setMode(mode): void {
      const current = line.value;
      const data = current?.resource.data.value;
      if (!current || !data || current.mode.value === mode) return;
      current.mode.value = mode;
      data.link = mode;
      if (mode === 'page') {
        data.page = stashedPage;
        stashedPage = null;
      } else if (data.page !== null) {
        stashedPage = data.page;
        data.page = null;
      }
    },

    selectPage(page): void {
      const data = line.value?.resource.data.value;
      if (!data) return;
      data.page = {
        id: page.id,
        title: page.title,
        status: page.status,
        disabled: page.disabled,
        category: page.category,
        translations: page.translations,
      };
      for (const row of data.translations) {
        if (row.label.trim() === '') {
          row.label = page.translations.find((translation) => translation.locale === row.locale)?.title ?? '';
        }
      }
    },

    async reloadLine(): Promise<void> {
      const current = line.value;
      if (!current || current.id === null) return;
      const fresh = await api.getResource<AdminMenuElement>(`${ELEMENT_RESOURCE}/${current.id}`).catch(() => null);
      if (!fresh || line.value !== current) return;
      const { id, parentId } = current;
      closeLine();
      await open(id, parentId, { ...fresh.data, version: fresh.etag, children: [] });
    },

    async cancelLine(): Promise<void> {
      await releaseLine();
    },

    async saveLine(): Promise<void> {
      const current = line.value;
      const data = current?.resource.data.value;
      if (!current || !data || current.resource.conflict.value) return;
      const created = current.id === null;
      const link = current.mode.value;
      const translations = allLocales(data.translations).map((row) => ({
        locale: row.locale,
        label: row.label,
        url: link === 'url' ? (row.url ?? '') : null,
      }));
      const fields = {
        link,
        translations,
        page: link === 'page' && data.page ? iri(PAGE_COLLECTION, data.page.id) : null,
        target: data.target,
        ...(tree.lineLayout.value ? { layout: data.layout } : {}),
      };
      const body = created
        ? {
            ...fields,
            menu: iri(MENU_RESOURCE, menuId),
            parent: current.parentId === null ? null : iri(ELEMENT_RESOURCE, current.parentId),
          }
        : fields;
      const saved = await current.resource.save(body);
      if (saved === null) return;
      closeLine();
      await run(
        async () => undefined,
        () => (created ? t('menu.notify.element_created') : t('menu.notify.element_saved'))
      );
    },

    dispose(): void {
      closeLine();
    },
  };
  return tree;
}

/**
 * Arbre du menu d'un formulaire, ligne ouverte fermée avec le composant
 * @param menuId
 * @param initial éléments lus avec le menu
 * @param source ressource du formulaire du menu
 * @param menuType type du menu du formulaire
 * @param onMenuRead menu relu après une écriture de l'arbre
 */
export function useMenuTree(
  menuId: number,
  initial: AdminMenuTreeElement[],
  source: object,
  menuType: () => string | undefined,
  onMenuRead?: (menu: AdminMenu) => void
): MenuTree {
  const { api, t, bootstrap } = useAdminContext();
  const tree = createMenuTree(
    {
      api,
      t,
      confirm: useConfirm().confirm,
      menuId,
      apiPrefix: bootstrap.api.prefix,
      locales: bootstrap.locales,
      source,
      menuType,
      onMenuRead,
      canPickPage: useCan().canOperation(PAGE_SEARCH_OPERATION),
    },
    initial
  );
  if (getCurrentInstance()) onBeforeUnmount(() => tree.dispose());
  return tree;
}
