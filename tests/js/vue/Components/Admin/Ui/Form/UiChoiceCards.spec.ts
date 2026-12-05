import { describe, expect, it } from 'vitest';
import { h } from 'vue';
import { mount } from '@vue/test-utils';
import UiChoiceCards from '@/vue/Components/Admin/Ui/Form/UiChoiceCards.vue';
import UiField from '@/vue/Components/Admin/Ui/Form/UiField.vue';
import { withLabels } from '@tests/vue/Components/Admin/Ui/support';
import type { ChoiceCardOption } from '@/ts/Admin/Ui/Form/UiChoiceCards.type';

const OPTIONS: ChoiceCardOption<string | null>[] = [
  { value: null, label: 'Comme le menu' },
  { value: 'mega', label: 'Grand menu' },
  { value: 'columns', label: 'Colonnes', disabled: true },
];

const mountCards = (props: Record<string, unknown> = {}) =>
  mount(UiChoiceCards, {
    props: { options: OPTIONS, label: 'Mise en page', modelValue: 'mega', ...props },
    slots: {
      thumbnail: ({ option, selected }: { option: ChoiceCardOption<string | number | null>; selected: boolean }) =>
        h('i', { 'data-thumbnail': String(option.value), 'data-selected': String(selected) }),
    },
  });

describe('UiChoiceCards', () => {
  it('coche la valeur courante et passe chaque option à la vignette', () => {
    const wrapper = mountCards();
    expect(wrapper.get('[role="radiogroup"]').attributes('aria-label')).toBe('Mise en page');
    const inputs = wrapper.findAll('input[type="radio"]');
    expect(inputs.map((input) => (input.element as HTMLInputElement).checked)).toEqual([false, true, false]);
    expect(new Set(inputs.map((input) => input.attributes('name'))).size).toBe(1);
    expect(wrapper.findAll('[data-thumbnail]').map((thumb) => thumb.attributes('data-selected'))).toEqual([
      'false',
      'true',
      'false',
    ]);
    expect((inputs[2].element as HTMLInputElement).disabled).toBe(true);
  });

  it('émet la valeur choisie, null compris', async () => {
    const wrapper = mountCards();
    await wrapper.findAll('input')[0].trigger('change');
    expect(wrapper.emitted('update:modelValue')).toEqual([[null]]);
  });

  it('garde le libellé pour les lecteurs d’écran et en infobulle en vignette seule', () => {
    const wrapper = mountCards({ layout: 'icon' });
    const card = wrapper.findAll('label')[1];
    expect(card.attributes('title')).toBe('Grand menu');
    expect(card.get('.sr-only:not(input)').text()).toBe('Grand menu');
  });

  it('désactive toutes les cartes', () => {
    const wrapper = mountCards({ disabled: true });
    expect(wrapper.findAll('input').every((input) => (input.element as HTMLInputElement).disabled)).toBe(true);
  });

  it("reçoit l'identifiant, le libellé et l'erreur de son UiField", () => {
    const wrapper = mount(
      UiField,
      withLabels({
        props: { label: 'Mise en page', id: 'render', error: 'Obligatoire' },
        slots: { default: () => h(UiChoiceCards, { options: OPTIONS, modelValue: null }) },
      })
    );
    const group = wrapper.get('[role="radiogroup"]');
    expect(group.attributes('id')).toBe('render');
    expect(group.attributes('aria-labelledby')).toBe('render-label');
    expect(group.attributes('aria-invalid')).toBe('true');
    expect(group.attributes('aria-describedby')).toBe('render-error');
  });
});
