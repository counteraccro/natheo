/**
 * @author Gourdon Aymeric
 * @version 1.0
 * État d'affichage de l'arbre d'un menu partagé avec ses lignes : niveaux repliés, glisser-déposer et actions qui
 * ouvrent une ligne ou un dialogue
 */
import { inject, nextTick, provide, reactive, type InjectionKey } from 'vue';
import {
  dropPlacement,
  type MenuDropPlace,
  type MenuTree,
  type MenuTreePlacement,
} from '@/vue/Composables/Admin/Menu/useMenuTree';
import type { AdminMenuPermissions, AdminMenuTreeElement } from '@/ts/Admin/Api/AdminMenu.type';

/** Part haute et basse d'une ligne où le dépôt se fait avant ou après elle, le milieu la prend pour parent */
const DROP_EDGE = 0.28;

export interface MenuTreeView {
  tree: MenuTree;
  readOnly: () => boolean;
  permissions: () => AdminMenuPermissions;
  /** Ids des éléments repliés */
  closed: Set<number>;
  /** Élément déplacé et ligne survolée */
  drag: { id: number | null; overId: number | null; place: MenuDropPlace | null };
  toggleOpen(id: number): void;
  openElement(element: AdminMenuTreeElement): Promise<void>;
  openNew(parentId: number | null): Promise<void>;
  openMove(element: AdminMenuTreeElement): void;
  /** Déplacement choisi au clavier : le focus revient au menu de la ligne déplacée */
  move(element: AdminMenuTreeElement, placement: MenuTreePlacement): Promise<void>;
  outdent(element: AdminMenuTreeElement): Promise<void>;
  dragStart(element: AdminMenuTreeElement, event: DragEvent): void;
  /** Ligne survolée : place du dépôt selon la hauteur du pointeur, rien quand le dépôt est impossible */
  dragOver(element: AdminMenuTreeElement, event: DragEvent): void;
  drop(element: AdminMenuTreeElement, event: DragEvent): Promise<void>;
  dragEnd(): void;
}

const KEY: InjectionKey<MenuTreeView> = Symbol('menuTreeView');

/**
 * Place du dépôt selon la position verticale du pointeur dans la ligne (0 en haut, 1 en bas)
 * @param ratio
 */
export const dropPlaceAt = (ratio: number): MenuDropPlace => {
  if (ratio < DROP_EDGE) return 'before';
  return ratio > 1 - DROP_EDGE ? 'after' : 'into';
};

/**
 * Crée l'état de l'arbre et le donne à ses lignes
 * @param tree
 * @param options
 */
export function provideMenuTreeView(
  tree: MenuTree,
  options: Pick<MenuTreeView, 'readOnly' | 'permissions' | 'openElement' | 'openNew' | 'openMove'>
): MenuTreeView {
  const closed = reactive(new Set<number>());
  const drag = reactive<MenuTreeView['drag']>({ id: null, overId: null, place: null });

  const placeOf = (element: AdminMenuTreeElement, event: DragEvent): MenuDropPlace | null => {
    if (drag.id === null) return null;
    const row = event.currentTarget as HTMLElement | null;
    const box = row?.getBoundingClientRect();
    const place = dropPlaceAt(box && box.height > 0 ? (event.clientY - box.top) / box.height : 0.5);
    return dropPlacement(tree.elements.value, drag.id, element.id, place) ? place : null;
  };

  // La ligne déplacée dans le DOM perd le focus
  const focusActions = async (id: number): Promise<void> => {
    await nextTick();
    document.querySelector<HTMLElement>(`[data-menu-node="${id}"] > div [aria-haspopup="menu"]`)?.focus();
  };

  const view: MenuTreeView = {
    tree,
    ...options,
    closed,
    drag,
    toggleOpen(id): void {
      if (closed.has(id)) closed.delete(id);
      else closed.add(id);
    },
    async move(element, placement): Promise<void> {
      if (placement.parentId !== null) closed.delete(placement.parentId);
      await tree.move(element, placement);
      await focusActions(element.id);
    },
    async outdent(element): Promise<void> {
      await tree.outdent(element);
      await focusActions(element.id);
    },
    dragStart(element, event): void {
      drag.id = element.id;
      if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', String(element.id));
      }
    },
    dragOver(element, event): void {
      const place = placeOf(element, event);
      if (place === null) return;
      event.preventDefault();
      drag.overId = element.id;
      drag.place = place;
    },
    async drop(element, event): Promise<void> {
      const place = placeOf(element, event);
      const dragged = drag.id === null ? null : tree.find(drag.id)?.element;
      view.dragEnd();
      if (place === null || !dragged) return;
      event.preventDefault();
      const placement = dropPlacement(tree.elements.value, dragged.id, element.id, place);
      if (!placement) return;
      if (place === 'into') closed.delete(element.id);
      await tree.move(dragged, placement);
    },
    dragEnd(): void {
      drag.id = null;
      drag.overId = null;
      drag.place = null;
    },
  };
  provide(KEY, view);
  return view;
}

/** État de l'arbre, dans une de ses lignes */
export function useMenuTreeView(): MenuTreeView {
  const view = inject(KEY);
  if (!view) throw new Error('useMenuTreeView() hors de MenuTreeField');
  return view;
}
