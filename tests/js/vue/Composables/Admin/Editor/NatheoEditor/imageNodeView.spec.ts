import { describe, expect, it } from 'vitest';
import { defineComponent, h, type PropType } from 'vue';
import EditorSurface from '@admin/Editors/NatheoEditor/Parts/EditorSurface.vue';
import { mountView } from '@tests/vue/Components/Admin/Editors/NatheoEditor/support';
import type { NatheoEditorView } from '@/ts/Admin/Editor/NatheoEditor/NatheoEditor.type';

const Surface = defineComponent({
  props: { view: { type: Object as PropType<NatheoEditorView>, required: true } },
  setup: (props) => () => h('div', [h(EditorSurface, { view: props.view })]),
});

/**
 * Image affichée dans une colonne de 400 px, large de 100 px au départ
 * @param markdown
 */
const mountImage = async (markdown: string) => {
  const mounted = await mountView(Surface, { modelValue: markdown });
  const image = mounted.wrapper.get<HTMLElement>('.natheo-editor-image').element;
  Object.defineProperty(image.parentElement, 'clientWidth', { value: 400 });
  image.getBoundingClientRect = () => ({ width: 100 }) as DOMRect;
  return { ...mounted, image };
};

/**
 * Glisse une poignée de dx pixels
 * @param handle
 * @param dx
 */
const drag = (handle: Element, dx: number): void => {
  handle.dispatchEvent(new PointerEvent('pointerdown', { button: 0, clientX: 500, pointerId: 1, bubbles: true }));
  handle.dispatchEvent(new PointerEvent('pointermove', { clientX: 500 + dx, pointerId: 1 }));
  handle.dispatchEvent(new PointerEvent('pointerup', { clientX: 500 + dx, pointerId: 1 }));
};

describe('imageNodeView', () => {
  it('affiche la taille et l’alignement sur l’enveloppe de l’image', async () => {
    const { wrapper, image } = await mountImage('Texte ![a](/a.png "T"){.image-medium .image-right}');
    expect(image.className).toBe('natheo-editor-image image-medium image-right');
    expect(image.dataset.handles).toBe('left');
    expect(image.querySelector('img')?.getAttribute('title')).toBe('T');
    wrapper.unmount();
  });

  it('applique la taille la plus proche au lâcher, en une étape', async () => {
    const { wrapper, image, emitted, editor } = await mountImage('Texte ![a](/a.png)');
    drag(image.querySelector('.natheo-editor-image-handle-bottom')!, 110);
    expect(emitted[emitted.length - 1]).toBe('Texte ![a](/a.png){.image-medium}');
    expect(image.style.width).toBe('');
    expect(editor().view.state.selection.toJSON()).toEqual({ type: 'node', anchor: 7 });
    editor().commands.undo();
    expect(emitted[emitted.length - 1]).toBe('Texte ![a](/a.png)');
    wrapper.unmount();
  });

  it('montre la taille visée pendant le glisser', async () => {
    const { wrapper, image } = await mountImage('Texte ![a](/a.png)');
    const handle = image.querySelector('.natheo-editor-image-handle-top')!;
    handle.dispatchEvent(new PointerEvent('pointerdown', { button: 0, clientX: 500, pointerId: 1, bubbles: true }));
    handle.dispatchEvent(new PointerEvent('pointermove', { clientX: 700, pointerId: 1 }));
    expect(image.style.width).toBe('300px');
    expect(image.querySelector('.natheo-editor-image-label')?.textContent).toBe('image_resize(image_size.large,75)');
    handle.dispatchEvent(new PointerEvent('pointerup', { clientX: 700, pointerId: 1 }));
    wrapper.unmount();
  });

  it('agrandit vers la gauche une image alignée à droite', async () => {
    const { wrapper, image, emitted } = await mountImage('Texte ![a](/a.png){.image-right}');
    drag(image.querySelector('.natheo-editor-image-handle-bottom')!, -300);
    expect(emitted[emitted.length - 1]).toBe('Texte ![a](/a.png){.image-full .image-right}');
    wrapper.unmount();
  });

  it('ne redimensionne pas en lecture seule', async () => {
    const { wrapper, emitted } = await mountView(Surface, { modelValue: 'Texte ![a](/a.png)', readonly: true });
    const image = wrapper.get<HTMLElement>('.natheo-editor-image').element;
    drag(image.querySelector('.natheo-editor-image-handle-bottom')!, 200);
    expect(emitted).toHaveLength(0);
    wrapper.unmount();
  });
});
