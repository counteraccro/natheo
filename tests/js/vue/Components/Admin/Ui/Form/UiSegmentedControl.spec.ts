import { describe, expect, it, vi } from 'vitest';
import { h } from 'vue';
import { mount } from '@vue/test-utils';
import UiSegmentedControl from '@/vue/Components/Admin/Ui/Form/UiSegmentedControl.vue';
import UiField from '@/vue/Components/Admin/Ui/Form/UiField.vue';
import { withLabels } from '@tests/vue/Components/Admin/Ui/support';
import type { SegmentedOption } from '@/ts/Admin/Ui/Form/UiSegmentedControl.type';

const OPTIONS: SegmentedOption[] = [
  { value: 'page', label: 'Page', icon: 'file' },
  { value: 'url', label: 'Adresse', disabled: true },
  { value: 'none', label: 'Aucun' },
];

const mountControl = (props: Record<string, unknown> = {}) => {
  const wrapper = mount(UiSegmentedControl<string>, {
    attachTo: document.body,
    props: {
      options: OPTIONS,
      label: 'Destination',
      modelValue: 'page',
      'onUpdate:modelValue': (value: string) => wrapper.setProps({ modelValue: value }),
      ...props,
    },
  });
  return wrapper;
};

describe('UiSegmentedControl', () => {
  it('expose un groupe de radios avec un seul arrêt de tabulation', () => {
    const wrapper = mountControl();
    expect(wrapper.get('[role="radiogroup"]').attributes('aria-label')).toBe('Destination');
    const radios = wrapper.findAll('[role="radio"]');
    expect(radios.map((radio) => radio.attributes('aria-checked'))).toEqual(['true', 'false', 'false']);
    expect(radios.map((radio) => radio.attributes('tabindex'))).toEqual(['0', '-1', '-1']);
    wrapper.unmount();
  });

  it('choisit au clic et émet change pour le UiField', async () => {
    const wrapper = mountControl();
    const changed = vi.fn();
    wrapper.element.addEventListener('change', changed);
    await wrapper.findAll('[role="radio"]')[2].trigger('click');
    expect(wrapper.emitted('update:modelValue')).toEqual([['none']]);
    expect(changed).toHaveBeenCalledOnce();
    wrapper.unmount();
  });

  it('passe les options désactivées aux flèches, revient au début et suit Début et Fin', async () => {
    const wrapper = mountControl();
    const radios = wrapper.findAll('[role="radio"]');
    await radios[0].trigger('keydown', { key: 'ArrowRight' });
    expect(wrapper.props('modelValue')).toBe('none');
    expect(document.activeElement).toBe(radios[2].element);
    await radios[2].trigger('keydown', { key: 'ArrowDown' });
    expect(wrapper.props('modelValue')).toBe('page');
    await radios[0].trigger('keydown', { key: 'End' });
    expect(wrapper.props('modelValue')).toBe('none');
    await radios[2].trigger('keydown', { key: 'Home' });
    expect(wrapper.props('modelValue')).toBe('page');
    wrapper.unmount();
  });

  it('donne la tabulation à la première option disponible sans choix', () => {
    const wrapper = mountControl({ modelValue: undefined, options: [OPTIONS[1], OPTIONS[2]] });
    expect(wrapper.findAll('[role="radio"]').map((radio) => radio.attributes('tabindex'))).toEqual(['-1', '0']);
    wrapper.unmount();
  });

  it('ne change rien une fois désactivé', async () => {
    const wrapper = mountControl({ disabled: true });
    const radios = wrapper.findAll('[role="radio"]');
    expect(radios.every((radio) => radio.attributes('disabled') !== undefined)).toBe(true);
    await radios[0].trigger('keydown', { key: 'ArrowRight' });
    expect(wrapper.emitted('update:modelValue')).toBeUndefined();
    wrapper.unmount();
  });

  it("reçoit l'identifiant, le libellé et l'aide de son UiField", () => {
    const wrapper = mount(
      UiField,
      withLabels({
        props: { label: 'Destination', id: 'link-mode', help: 'Aide' },
        slots: { default: () => h(UiSegmentedControl<string>, { options: OPTIONS, modelValue: 'page' }) },
      })
    );
    const group = wrapper.get('[role="radiogroup"]');
    expect(group.attributes('id')).toBe('link-mode');
    expect(group.attributes('aria-labelledby')).toBe('link-mode-label');
    expect(group.attributes('aria-label')).toBeUndefined();
    expect(group.attributes('aria-describedby')).toBe('link-mode-help');
  });
});
