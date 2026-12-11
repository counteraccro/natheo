import { describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';
import { flushPromises, mount } from '@vue/test-utils';
import UiCombobox from '@/vue/Components/Admin/Ui/Form/UiCombobox.vue';
import UiField from '@/vue/Components/Admin/Ui/Form/UiField.vue';
import { withLabels } from '@tests/vue/Components/Admin/Ui/support';
import type { ComboboxOption } from '@/ts/Admin/Ui/Form/UiCombobox.type';

const OPTIONS: ComboboxOption<number>[] = [
  { value: 1, label: 'Accueil', description: '/fr/page/accueil', badge: { label: 'En ligne', tone: 'success' } },
  { value: 2, label: 'Archivée', note: 'Réservé à un administrateur', disabled: true },
  { value: 3, label: 'Équipe', note: 'Affiche « Menu du haut »', color: '#ff0000' },
];

/** Attend la recherche lancée après le délai, nul dans ces tests */
const settle = async (): Promise<void> => {
  await new Promise((resolve) => setTimeout(resolve, 0));
  await flushPromises();
};

function mountBox(search = vi.fn().mockResolvedValue(OPTIONS), props: Record<string, unknown> = {}) {
  const wrapper = mount(UiCombobox, withLabels({ attachTo: document.body, props: { search, delay: 0, ...props } }));
  return { wrapper, search, input: wrapper.get('input') };
}

describe('UiCombobox', () => {
  it('relie le champ à sa liste et annonce le résultat actif et le nombre de résultats', async () => {
    const { wrapper, input } = mountBox();
    expect(input.attributes()).toMatchObject({
      role: 'combobox',
      'aria-expanded': 'false',
      'aria-autocomplete': 'list',
    });
    await input.setValue('a');
    await settle();

    const listbox = wrapper.get('[role="listbox"]');
    expect(input.attributes('aria-controls')).toBe(listbox.attributes('id'));
    expect(input.attributes('aria-expanded')).toBe('true');
    const options = wrapper.findAll('[role="option"]');
    expect(options).toHaveLength(3);
    expect(input.attributes('aria-activedescendant')).toBe(options[0].attributes('id'));
    expect(options[0].attributes('aria-selected')).toBe('true');
    expect(options[0].text()).toContain('/fr/page/accueil');
    expect(options[0].text()).toContain('En ligne');
    expect(options[1].attributes('aria-disabled')).toBe('true');
    expect(options[1].text()).toContain('Réservé à un administrateur');
    expect(options[0].find('[style]').exists()).toBe(false);
    expect(options[2].get('[aria-hidden="true"][style]').attributes('style')).toContain('background-color');
    expect(wrapper.get('[role="status"]').text()).toBe('combobox.results(3)');
    wrapper.unmount();
  });

  it('choisit au clavier sans envoyer le formulaire, ne choisit pas un résultat refusé', async () => {
    const { wrapper, input } = mountBox();
    await input.setValue('a');
    await settle();
    await input.trigger('keydown', { key: 'ArrowDown' });
    const refused = await input.trigger('keydown', { key: 'Enter' });
    expect(refused).toBeUndefined();
    expect(wrapper.emitted('select')).toBeUndefined();

    await input.trigger('keydown', { key: 'ArrowDown' });
    const event = new KeyboardEvent('keydown', { key: 'Enter', cancelable: true });
    input.element.dispatchEvent(event);
    await flushPromises();
    expect(event.defaultPrevented).toBe(true);
    expect(wrapper.emitted('select')?.[0]).toEqual([OPTIONS[2]]);
    expect((input.element as HTMLInputElement).value).toBe('');
    expect(input.attributes('aria-expanded')).toBe('false');
    wrapper.unmount();
  });

  it('choisit à la souris et ferme à Échap sans fermer le dialogue parent', async () => {
    const parentKeydown = vi.fn();
    const Host = defineComponent({
      setup: () => () =>
        h('div', { onKeydown: parentKeydown }, [
          h(UiCombobox, { search: vi.fn().mockResolvedValue(OPTIONS), delay: 0 }),
        ]),
    });
    const wrapper = mount(Host, withLabels({ attachTo: document.body }));
    const input = wrapper.get('input');
    await input.setValue('a');
    await settle();
    await wrapper.findAll('[role="option"]')[0].trigger('click');
    expect(wrapper.findComponent(UiCombobox).emitted('select')?.[0]).toEqual([OPTIONS[0]]);

    await input.setValue('b');
    await settle();
    await input.trigger('keydown', { key: 'Escape' });
    expect(input.attributes('aria-expanded')).toBe('false');
    expect(parentKeydown).not.toHaveBeenCalled();
    wrapper.unmount();
  });

  it('affiche le texte du module sans résultat et l’échec de la recherche', async () => {
    const { wrapper, input } = mountBox(vi.fn().mockResolvedValue([]), { emptyText: 'Aucune page' });
    await input.setValue('z');
    await settle();
    expect(wrapper.get('[role="listbox"]').text()).toBe('Aucune page');
    expect(wrapper.get('[role="status"]').text()).toBe('combobox.results(0)');
    wrapper.unmount();

    const failing = mountBox(vi.fn().mockRejectedValue(new Error('500')));
    await failing.input.setValue('z');
    await settle();
    expect(failing.wrapper.get('[role="listbox"]').text()).toBe('combobox.error');
    failing.wrapper.unmount();
  });

  it('prend l’identifiant et l’état du UiField parent', async () => {
    const wrapper = mount(
      UiField,
      withLabels({
        props: { label: 'Rattacher une page', help: 'Aide' },
        slots: { default: () => h(UiCombobox, { search: vi.fn().mockResolvedValue([]) }) },
      })
    );
    const input = wrapper.get('input');
    expect(wrapper.get('label').attributes('for')).toBe(input.attributes('id'));
    expect(input.attributes('aria-describedby')).toBeTruthy();
  });
});
