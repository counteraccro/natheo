import { describe, expect, it } from 'vitest';
import { h } from 'vue';
import { mount } from '@vue/test-utils';
import { createMemoryHistory, createRouter } from 'vue-router';
import DashboardBlockList from '@/vue/Components/Admin/App/DashboardBlockList.vue';

const router = createRouter({
  history: createMemoryHistory(),
  routes: [{ path: '/pages/:id', name: 'page_edit', component: { render: () => null } }],
});

describe('DashboardBlockList', () => {
  it('mène chaque ligne à son élément, avec rang, texte, précision et état', () => {
    const wrapper = mount(DashboardBlockList, {
      props: {
        items: [{ key: 4, to: { name: 'page_edit', params: { id: 4 } }, title: 'Blog', rank: 1, detail: 'Créée hier' }],
        empty: 'Aucune page',
      },
      slots: { end: ({ item }: { item: { title: string } }) => h('em', item.title.toUpperCase()) },
      global: { plugins: [router] },
    });
    const link = wrapper.get('a');
    expect(link.attributes('href')).toBe('/pages/4');
    expect(link.text()).toContain('1');
    expect(link.text()).toContain('Créée hier');
    expect(wrapper.get('em').text()).toBe('BLOG');
  });

  it('affiche le texte vide sans ligne', () => {
    const wrapper = mount(DashboardBlockList, {
      props: { items: [], empty: 'Aucune page' },
      global: { plugins: [router] },
    });
    expect(wrapper.find('ul').exists()).toBe(false);
    expect(wrapper.text()).toBe('Aucune page');
  });
});
