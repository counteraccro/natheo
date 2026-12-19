import { describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import UiHighlight from '@/vue/Components/Admin/Ui/Display/UiHighlight.vue';

describe('UiHighlight', () => {
  it('surligne le terme et échappe le texte', () => {
    const wrapper = mount(UiHighlight, { props: { text: '<b>Zorglub</b> et zorglub', term: 'zorglub' } });
    expect(wrapper.findAll('mark').map((mark) => mark.text())).toEqual(['Zorglub', 'zorglub']);
    expect(wrapper.find('b').exists()).toBe(false);
    expect(wrapper.text()).toBe('<b>Zorglub</b> et zorglub');
  });
});
