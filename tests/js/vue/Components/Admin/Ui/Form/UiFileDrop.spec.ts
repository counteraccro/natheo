import { describe, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import UiFileDrop from '@/vue/Components/Admin/Ui/Form/UiFileDrop.vue';
import type { FileDropPayload } from '@/ts/Admin/Ui/Form/UiFileDrop.type';
import { withLabels } from '@tests/vue/Components/Admin/Ui/support';

const file = (name: string): File => new File(['x'], name, { type: 'image/png' });

/** dataTransfer d'un glisser : fichiers du bureau, ou élément de la page sans fichier */
const transfer = (files: File[] = [file('a.png')], types: string[] = ['Files']) => ({
  dataTransfer: { types, files, dropEffect: 'none' },
});

const covering = (props: Record<string, unknown> = {}) =>
  mount(
    UiFileDrop,
    withLabels({
      props: { targetSelector: '[data-folder]', ...props },
      slots: {
        default:
          '<div class="plate"><div data-folder="logos" class="folder"><span class="name">Logos</span></div></div>',
        overlay: '<template #overlay="{ target }">vers {{ target ? target.dataset.folder : "racine" }}</template>',
      },
    })
  );

describe('UiFileDrop', () => {
  it('affiche une zone avec le bouton de choix et les types acceptés', () => {
    const wrapper = mount(UiFileDrop, withLabels({ props: { hint: 'Images jusqu’à 20 Mo' } }));
    expect(wrapper.text()).toContain('file_drop.zone');
    expect(wrapper.text()).toContain('file_drop.choose');
    expect(wrapper.text()).toContain('Images jusqu’à 20 Mo');
  });

  it('ouvre la fenêtre de choix et émet les fichiers choisis', async () => {
    const wrapper = mount(UiFileDrop, withLabels({ props: { accept: 'image/*' } }));
    const input = wrapper.get('input[type="file"]');
    const click = vi.spyOn(input.element as HTMLInputElement, 'click');
    await wrapper.get('button').trigger('click');
    expect(click).toHaveBeenCalledOnce();
    expect(input.attributes('accept')).toBe('image/*');

    Object.defineProperty(input.element, 'files', { value: [file('a.png'), file('b.png')], configurable: true });
    await input.trigger('change');
    const payload = wrapper.emitted('files')?.[0][0] as FileDropPayload;
    expect(payload.files.map((f) => f.name)).toEqual(['a.png', 'b.png']);
    expect(payload.target).toBeNull();
  });

  it('montre le calque pendant le glisser de fichiers et émet les fichiers lâchés', async () => {
    const wrapper = covering();
    expect(wrapper.find('[aria-hidden="true"].absolute').exists()).toBe(false);
    await wrapper.trigger('dragenter', transfer());
    await wrapper.get('.plate').trigger('dragover', transfer());
    expect(wrapper.text()).toContain('vers racine');

    await wrapper.get('.plate').trigger('drop', transfer([file('a.png')]));
    expect(wrapper.text()).not.toContain('vers racine');
    expect((wrapper.emitted('files')?.[0][0] as FileDropPayload).target).toBeNull();
  });

  it('donne la cible sous le pointeur au calque et au dépôt', async () => {
    const wrapper = covering();
    await wrapper.trigger('dragenter', transfer());
    await wrapper.get('.name').trigger('dragover', transfer());
    expect(wrapper.text()).toContain('vers logos');
    expect(wrapper.get('.folder').attributes()).toHaveProperty('data-drop-active');

    await wrapper.get('.name').trigger('drop', transfer());
    const payload = wrapper.emitted('files')?.[0][0] as FileDropPayload;
    expect(payload.target).toBe(wrapper.get('.folder').element);
    expect(wrapper.get('.folder').attributes()).not.toHaveProperty('data-drop-active');
  });

  it('ignore le glisser d’un élément de la page', async () => {
    const wrapper = covering();
    await wrapper.trigger('dragenter', transfer([], ['text/plain']));
    expect(wrapper.text()).not.toContain('vers racine');
    await wrapper.trigger('drop', transfer([], ['text/plain']));
    expect(wrapper.emitted('files')).toBeUndefined();
  });

  it('cache le calque quand le glisser sort de la zone, enfants compris', async () => {
    const wrapper = covering();
    await wrapper.trigger('dragenter', transfer());
    await wrapper.get('.plate').trigger('dragenter', transfer());
    await wrapper.get('.plate').trigger('dragleave', transfer());
    expect(wrapper.text()).toContain('vers racine');
    await wrapper.trigger('dragleave', transfer());
    expect(wrapper.text()).not.toContain('vers racine');
  });

  it('garde un seul fichier sans multiple et ne réagit pas désactivée', async () => {
    const single = covering({ multiple: false });
    await single.trigger('drop', transfer([file('a.png'), file('b.png')]));
    expect((single.emitted('files')?.[0][0] as FileDropPayload).files).toHaveLength(1);

    const disabled = covering({ disabled: true });
    await disabled.trigger('dragenter', transfer());
    await disabled.trigger('drop', transfer());
    expect(disabled.text()).not.toContain('vers racine');
    expect(disabled.emitted('files')).toBeUndefined();
  });
});
