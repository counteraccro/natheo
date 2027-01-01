import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, inject } from 'vue';
import { flushPromises } from '@vue/test-utils';
import { UiTooltip } from '@ui';
import { mountFront } from '@tests/vue/Components/Front/support';
import { EDIT, previewOf, stubEditApi } from '@tests/vue/Composables/Front/Edit/support';
import SiteTextEditor from '@/vue/Components/Front/Shared/SiteTextEditor.vue';
import { SITE_EDITOR } from '@/vue/Composables/Admin/Editor/NatheoEditor/siteEditor';
import { startPageEditing } from '@/vue/Composables/Front/Edit/startPageEditing';
import type { NatheoEditorRenderProps } from '@/ts/Admin/Editor/NatheoEditor/NatheoEditor.type';

afterEach(() => vi.unstubAllGlobals());

const datas = { edit: EDIT, preview: previewOf('En ligne'), userToken: 'session', locales: ['fr'] };

describe('SiteTextEditor', () => {
  it('monte le rendu du thème, texte au style du site et infobulles dans leur conteneur', async () => {
    stubEditApi();
    document.documentElement.dataset.frontTheme = 'natheo_horizon';
    const seen = vi.fn();
    const Render = defineComponent({
      props: { view: { type: Object, required: true } },
      setup(props) {
        const { view } = props as unknown as NatheoEditorRenderProps;
        seen(view.siteTheme, view.contentAttributes.value, inject(SITE_EDITOR)?.theme);
        return () => h(UiTooltip, { text: 'Gras' }, () => h('button', { class: 'render' }, 'B'));
      },
    });
    const Page = defineComponent({
      setup() {
        const editing = startPageEditing();
        return () =>
          editing.ready.value
            ? h(SiteTextEditor, { id: 'texte', label: 'Texte', modelValue: '# Bonjour', render: Render })
            : null;
      },
    });
    const wrapper = mountFront(Page, {}, datas);
    await vi.waitFor(() => expect(wrapper.find('.natheo-admin .render').exists()).toBe(true), { timeout: 10000 });
    expect(seen).toHaveBeenCalledWith(
      null,
      { class: 'nh-prose', 'data-front-theme': 'natheo_horizon' },
      'natheo_horizon'
    );
    expect(document.querySelector('body > .natheo-admin [role="tooltip"]')?.textContent).toContain('Gras');
    wrapper.unmount();
    await flushPromises();
    expect(document.querySelector('.natheo-admin')).toBeNull();
    delete document.documentElement.dataset.frontTheme;
  });

  it('refuse d’être monté avant la fin du chargement', () => {
    vi.spyOn(console, 'warn').mockImplementation(() => undefined);
    expect(() => mountFront(SiteTextEditor, { id: 'texte', modelValue: '' }, datas)).toThrow('startPageEditing()');
  });
});
