import { describe, expect, it } from 'vitest';
import { defineComponent, h, nextTick, type PropType } from 'vue';
import EditorImageBar from '@admin/Editors/NatheoEditor/Parts/EditorImageBar.vue';
import EditorSurface from '@admin/Editors/NatheoEditor/Parts/EditorSurface.vue';
import { mountView } from '@tests/vue/Components/Admin/Editors/NatheoEditor/support';
import type { NatheoEditorView } from '@/ts/Admin/Editor/NatheoEditor/NatheoEditor.type';

/** Sous-barre avec la zone de saisie, qui rafraîchit la vue à chaque transaction */
const Bar = defineComponent({
  props: { view: { type: Object as PropType<NatheoEditorView>, required: true } },
  setup: (props) => () => h('div', [h(EditorImageBar, { view: props.view }), h(EditorSurface, { view: props.view })]),
});

describe('EditorImageBar', () => {
  it('n’apparaît que sur une image sélectionnée', async () => {
    const { wrapper, editor } = await mountView(Bar, { modelValue: 'Texte ![a](/a.png)' });
    expect(wrapper.find('[role="toolbar"]').exists()).toBe(false);
    editor().commands.setNodeSelection(7);
    await expect.poll(() => wrapper.find('[role="toolbar"]').exists()).toBe(true);
    expect(wrapper.get('[role="toolbar"]').attributes('aria-label')).toBe('image_toolbar');
    wrapper.unmount();
  });

  it('change la taille et l’alignement en gardant l’image sélectionnée', async () => {
    const { wrapper, editor, emitted } = await mountView(Bar, { modelValue: 'Texte ![a](/a.png)' });
    editor().commands.setNodeSelection(7);
    await expect.poll(() => wrapper.find('[role="toolbar"]').exists()).toBe(true);
    const medium = wrapper.findAll('button').find((button) => button.text() === 'image_size.medium')!;
    await medium.trigger('click');
    await wrapper.get('button[aria-label="image_align.center"]').trigger('click');
    expect(emitted[emitted.length - 1]).toBe('Texte ![a](/a.png){.image-medium .image-center}');
    await expect.poll(() => medium.attributes('aria-pressed')).toBe('true');
    expect(editor().isActive('image')).toBe(true);
    wrapper.unmount();
  });

  it('ouvre la fenêtre de l’image', async () => {
    const { wrapper, editor, view } = await mountView(Bar, { modelValue: 'Texte ![a](/a.png)' });
    editor().commands.setNodeSelection(7);
    await expect.poll(() => wrapper.find('[role="toolbar"]').exists()).toBe(true);
    await wrapper
      .findAll('button')
      .find((button) => button.text() === 'image_edit')!
      .trigger('click');
    await expect.poll(() => view.dialog.value?.command).toBe('image');
    wrapper.unmount();
  });

  it('se cache en lecture seule et en mode source', async () => {
    const { wrapper, editor, view } = await mountView(Bar, { modelValue: 'Texte ![a](/a.png)' });
    editor().commands.setNodeSelection(7);
    view.source.value = true;
    await nextTick();
    expect(wrapper.find('[role="toolbar"]').exists()).toBe(false);
    wrapper.unmount();
  });
});
