/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Vue de l'image de Natheo-Editor : image avec sa taille et son alignement, poignées qui s'arrêtent sur les tailles
 */
import type { NodeViewRenderer } from '@tiptap/core';
import type { Node as ProseMirrorNode } from '@tiptap/pm/model';
import {
  IMAGE_SIZE_WIDTHS,
  imageLayoutClasses,
  nearestImageSize,
} from '@/vue/Composables/Admin/Editor/NatheoEditor/imageLayout';
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import type { NatheoEditorTranslate } from '@/ts/Admin/Editor/NatheoEditor/NatheoEditor.type';
import type { NatheoEditorImageSize } from '@/ts/Admin/Editor/NatheoEditor/NatheoEditorImage.type';

/** Libellé de chaque taille */
export const IMAGE_SIZE_LABELS: Record<NatheoEditorImageSize, string> = {
  small: t('admin_ui.natheo_editor.image_size.small'),
  medium: t('admin_ui.natheo_editor.image_size.medium'),
  large: t('admin_ui.natheo_editor.image_size.large'),
  full: t('admin_ui.natheo_editor.image_size.full'),
};

/** Étiquette montrée pendant le glisser : taille visée et sa largeur */
const RESIZE_LABEL = t('admin_ui.natheo_editor.image_resize');

/** Largeur minimale pendant le glisser, en pixels */
const MIN_WIDTH = 32;

/**
 * Vue de l'image ; les poignées sont du côté opposé à l'alignement
 * @param translate traducteur de l'étiquette, absent hors de la vue (tests sans affichage)
 */
export function imageNodeView(translate?: NatheoEditorTranslate): NodeViewRenderer {
  return ({ node: initial, editor, getPos }) => {
    let node: ProseMirrorNode = initial;
    const dom = document.createElement('span');
    const img = document.createElement('img');
    img.draggable = false;
    const label = document.createElement('span');
    label.className = 'natheo-editor-image-label';
    label.setAttribute('aria-hidden', 'true');
    label.hidden = true;
    const handles = ['top', 'bottom'].map((corner) => {
      const handle = document.createElement('span');
      handle.className = `natheo-editor-image-handle natheo-editor-image-handle-${corner}`;
      handle.setAttribute('aria-hidden', 'true');
      return handle;
    });
    dom.append(img, label, ...handles);

    const render = (): void => {
      const { src, alt, title, size, align } = node.attrs;
      dom.className = ['natheo-editor-image', ...imageLayoutClasses({ size, align })].join(' ');
      dom.dataset.handles = align === 'right' ? 'left' : 'right';
      if (img.getAttribute('src') !== src) img.setAttribute('src', src ?? '');
      img.alt = alt ?? '';
      if (title) img.title = title;
      else img.removeAttribute('title');
    };
    render();

    const startResize = (event: PointerEvent): void => {
      if (!editor.isEditable || event.button !== 0) return;
      event.preventDefault();
      const handle = event.currentTarget as HTMLElement;
      handle.setPointerCapture(event.pointerId);
      const column = (dom.parentElement ?? editor.view.dom).clientWidth;
      const startWidth = dom.getBoundingClientRect().width;
      const direction = dom.dataset.handles === 'left' ? -1 : 1;
      let size = nearestImageSize((startWidth / column) * 100);

      const move = (moved: PointerEvent): void => {
        const width = Math.min(column, Math.max(MIN_WIDTH, startWidth + direction * (moved.clientX - event.clientX)));
        size = nearestImageSize((width / column) * 100);
        dom.style.width = `${width}px`;
        label.hidden = false;
        label.textContent = translate
          ? translate(RESIZE_LABEL, {
              size: translate(IMAGE_SIZE_LABELS[size]),
              width: IMAGE_SIZE_WIDTHS[size],
            })
          : size;
      };
      const end = (): void => {
        handle.removeEventListener('pointermove', move);
        handle.removeEventListener('pointerup', end);
        handle.removeEventListener('pointercancel', end);
        const resized = label.hidden === false;
        dom.style.width = '';
        label.hidden = true;
        const position = getPos();
        if (!resized || position === undefined) return;
        editor
          .chain()
          .focus()
          .setNodeSelection(position)
          .updateAttributes('image', { size })
          .setNodeSelection(position)
          .run();
      };
      handle.addEventListener('pointermove', move);
      handle.addEventListener('pointerup', end);
      handle.addEventListener('pointercancel', end);
    };
    handles.forEach((handle) => handle.addEventListener('pointerdown', startResize));

    return {
      dom,
      update: (updated) => {
        if (updated.type !== node.type) return false;
        node = updated;
        render();
        return true;
      },
      stopEvent: (event) => handles.some((handle) => handle.contains(event.target as Node)),
      ignoreMutation: (mutation) => mutation.type !== 'selection',
    };
  };
}
