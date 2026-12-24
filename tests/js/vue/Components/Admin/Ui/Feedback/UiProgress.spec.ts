import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import UiProgress from '@/vue/Components/Admin/Ui/Feedback/UiProgress.vue';

describe('UiProgress', () => {
  it('annonce sa valeur et remplit la barre en proportion', () => {
    const wrapper = mount(UiProgress, { props: { label: 'Envoi de a.png', value: 30, max: 60 } });
    const bar = wrapper.get('[role="progressbar"]');
    expect(bar.attributes()).toMatchObject({
      'aria-label': 'Envoi de a.png',
      'aria-valuemin': '0',
      'aria-valuemax': '60',
      'aria-valuenow': '30',
    });
    expect(wrapper.get('span').attributes('style')).toContain('width: 50%');
  });

  it('borne la valeur entre 0 et le maximum', () => {
    const over = mount(UiProgress, { props: { label: 'Envoi', value: 140 } });
    expect(over.get('[role="progressbar"]').attributes('aria-valuenow')).toBe('100');
    const under = mount(UiProgress, { props: { label: 'Envoi', value: -5 } });
    expect(under.get('span').attributes('style')).toContain('width: 0%');
  });

  it('reste indéterminée sans valeur', () => {
    const wrapper = mount(UiProgress, { props: { label: 'Préparation' } });
    expect(wrapper.get('[role="progressbar"]').attributes('aria-valuenow')).toBeUndefined();
    expect(wrapper.get('span').classes()).toContain('ui-progress-indeterminate');
  });
});
