/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Glisser des dossiers et des médias de la médiathèque sur un dossier (déplacer) ou sur la corbeille ; un dossier ne
 * va ni dans lui-même ni dans ses descendants
 */
import { ref, type Ref } from 'vue';
import { parseMediaKey, type MediaKey } from '@/vue/Composables/Admin/Media/mediaFormat';

/** Cible d'un dépôt : un dossier (null pour la racine) ou la corbeille */
export type MediaDropTarget = { folder: number | null } | 'trash';

export interface MediaDragDeps {
  /** Éléments sélectionnés, glissés ensemble quand l'élément saisi en fait partie */
  selected: () => Set<MediaKey>;
  subtreeIds: (folder: number) => Set<number>;
  onMove: (keys: MediaKey[], folder: number | null) => void;
  onTrash: (keys: MediaKey[]) => void;
}

export interface MediaDrag {
  dragging: Ref<MediaKey[] | null>;
  /** Cible survolée, pour la mettre en avant */
  over: Ref<string | null>;
  start(key: MediaKey, event: DragEvent): void;
  end(): void;
  accepts(target: MediaDropTarget): boolean;
  enter(target: MediaDropTarget, event: DragEvent): void;
  leave(target: MediaDropTarget): void;
  drop(target: MediaDropTarget, event: DragEvent): void;
}

/** Nom d'une cible, pour savoir laquelle est survolée */
export const dropTargetId = (target: MediaDropTarget): string =>
  target === 'trash' ? 'trash' : `folder:${target.folder ?? 'root'}`;

/**
 * Crée le glisser-déposer
 * @param deps
 */
export function createMediaDrag(deps: MediaDragDeps): MediaDrag {
  const dragging = ref<MediaKey[] | null>(null);
  const over = ref<string | null>(null);

  const accepts = (target: MediaDropTarget): boolean => {
    if (dragging.value === null) return false;
    if (target === 'trash' || target.folder === null) return true;
    const destination = target.folder;
    return !dragging.value.some((key) => {
      const item = parseMediaKey(key);
      return item.folder && deps.subtreeIds(item.id).has(destination);
    });
  };

  return {
    dragging,
    over,
    start(key: MediaKey, event: DragEvent): void {
      const selected = deps.selected();
      dragging.value = selected.has(key) ? [...selected] : [key];
      if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', dragging.value.join(','));
      }
    },
    end(): void {
      dragging.value = null;
      over.value = null;
    },
    accepts,
    enter(target: MediaDropTarget, event: DragEvent): void {
      if (!accepts(target)) return;
      event.preventDefault();
      if (event.dataTransfer) event.dataTransfer.dropEffect = 'move';
      over.value = dropTargetId(target);
    },
    leave(target: MediaDropTarget): void {
      if (over.value === dropTargetId(target)) over.value = null;
    },
    drop(target: MediaDropTarget, event: DragEvent): void {
      if (!accepts(target) || dragging.value === null) return;
      event.preventDefault();
      event.stopPropagation();
      const keys = dragging.value;
      dragging.value = null;
      over.value = null;
      if (target === 'trash') deps.onTrash(keys);
      else deps.onMove(keys, target.folder);
    },
  };
}
