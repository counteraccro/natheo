import { describe, expect, it, vi } from 'vitest';
import { createMediaDrag } from '@/vue/Composables/Admin/Media/useMediaDrag';
import type { MediaKey } from '@/vue/Composables/Admin/Media/mediaFormat';

const event = () =>
  ({ preventDefault: vi.fn(), stopPropagation: vi.fn(), dataTransfer: { setData: vi.fn() } }) as unknown as DragEvent;

function setup(selected: MediaKey[] = []) {
  const onMove = vi.fn();
  const onTrash = vi.fn();
  const drag = createMediaDrag({
    selected: () => new Set(selected),
    subtreeIds: (folder) => new Set(folder === 1 ? [1, 2] : [folder]),
    onMove,
    onTrash,
  });
  return { drag, onMove, onTrash };
}

describe('createMediaDrag', () => {
  it('glisse toute la sélection quand l’élément saisi en fait partie', () => {
    const { drag, onMove } = setup(['m:1', 'm:2']);
    drag.start('m:2', event());
    drag.drop({ folder: 3 }, event());
    expect(onMove).toHaveBeenCalledWith(['m:1', 'm:2'], 3);
    expect(drag.dragging.value).toBeNull();
  });

  it('refuse un dossier dans lui-même ou ses descendants', () => {
    const { drag, onMove } = setup();
    drag.start('f:1', event());
    expect(drag.accepts({ folder: 2 })).toBe(false);
    expect(drag.accepts({ folder: null })).toBe(true);
    drag.drop({ folder: 2 }, event());
    expect(onMove).not.toHaveBeenCalled();
  });

  it('met en avant la cible survolée et jette sur la corbeille', () => {
    const { drag, onTrash } = setup();
    drag.start('m:4', event());
    drag.enter('trash', event());
    expect(drag.over.value).toBe('trash');
    drag.drop('trash', event());
    expect(onTrash).toHaveBeenCalledWith(['m:4']);
  });

  it('ignore un glisser qui ne vient pas de la médiathèque', () => {
    const { drag } = setup();
    const over = event();
    drag.enter({ folder: 3 }, over);
    expect(over.preventDefault).not.toHaveBeenCalled();
  });
});
