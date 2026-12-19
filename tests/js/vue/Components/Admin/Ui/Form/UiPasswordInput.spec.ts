import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import UiPasswordInput from '@/vue/Components/Admin/Ui/Form/UiPasswordInput.vue';
import { withLabels } from '@tests/vue/Components/Admin/Ui/support';

describe('UiPasswordInput', () => {
  it('affiche puis masque la saisie', async () => {
    const wrapper = mount(
      UiPasswordInput,
      withLabels({ props: { autocomplete: 'new-password', name: 'password', modelValue: 'Secret#1' } })
    );
    const input = wrapper.get('input');
    const button = wrapper.get('button');
    expect(input.attributes('type')).toBe('password');
    expect(input.attributes('name')).toBe('password');
    expect(button.attributes('aria-label')).toBe('password_input.show');

    await button.trigger('click');
    expect(input.attributes('type')).toBe('text');
    expect(button.attributes('aria-pressed')).toBe('true');
    expect(button.attributes('aria-label')).toBe('password_input.hide');
  });
});
