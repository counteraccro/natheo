import { describe, expect, it } from 'vitest';
import EditorSurface from '@admin/Editors/NatheoEditor/Parts/EditorSurface.vue';
import { defineComponent, h, type PropType } from 'vue';
import { mountView } from '@tests/vue/Components/Admin/Editors/NatheoEditor/support';
import { videoTitleMarkdown, videoTitleText } from '@/vue/Composables/Admin/Editor/NatheoEditor/videoNodeView';
import type { NatheoEditorView } from '@/ts/Admin/Editor/NatheoEditor/NatheoEditor.type';

const Surface = defineComponent({
  props: { view: { type: Object as PropType<NatheoEditorView>, required: true } },
  setup: (props) => () => h('div', [h(EditorSurface, { view: props.view })]),
});

describe('videoNodeView', () => {
  it('montre le lecteur d’un fichier, sans couverture, et sa légende', async () => {
    const { wrapper } = await mountView(Surface, { modelValue: '![Visite \\*](/assets/medias/visite.mp4)' });
    const video = wrapper.get('.natheo-editor-video video');
    expect(video.attributes()).toMatchObject({ src: '/assets/medias/visite.mp4', preload: 'metadata' });
    expect(video.attributes('poster')).toBeUndefined();
    expect(wrapper.get('.natheo-editor-video-caption').text()).toBe('Visite *video.source_media');
    wrapper.unmount();
  });

  it('montre la figure d’un hébergeur sans iframe ni ressource distante', async () => {
    const { wrapper } = await mountView(Surface, { modelValue: '![Démo](https://youtu.be/dQw4w9WgXcQ)' });
    const figure = wrapper.get('.natheo-editor-video .natheo-video-embed');
    expect(figure.attributes('data-video-id')).toBe('dQw4w9WgXcQ');
    expect(figure.get('.natheo-video-provider').text()).toBe('YouTube');
    expect(wrapper.find('iframe').exists()).toBe(false);
    expect(wrapper.find('.natheo-editor-video img').exists()).toBe(false);
    expect(wrapper.get('.natheo-editor-video-caption').text()).toBe('DémoYouTube');
    wrapper.unmount();
  });

  it('lit et écrit le titre avec ses échappements', () => {
    expect(videoTitleText('a \\[b\\] \\* c')).toBe('a [b] * c');
    expect(videoTitleMarkdown('a [b] \\ c')).toBe('a \\[b\\] \\\\ c');
    const typed = 'a *b* _c_ `d` ~e~ R&D <x>';
    expect(videoTitleMarkdown(typed)).toBe('a \\*b\\* \\_c\\_ \\`d\\` \\~e\\~ R\\&D \\<x>');
    expect(videoTitleText(videoTitleMarkdown(typed))).toBe(typed);
  });
});
