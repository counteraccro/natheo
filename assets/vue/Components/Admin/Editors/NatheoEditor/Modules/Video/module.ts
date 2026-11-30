/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module vidéo de Natheo-Editor : vidéo de la médiathèque, YouTube ou Dailymotion écrite comme une image, reconnue à
 * son adresse
 */
import { Node, type Editor } from '@tiptap/core';
import { NodeSelection } from '@tiptap/pm/state';
import { defineNatheoEditorModule } from '@/vue/Composables/Admin/Editor/NatheoEditor/defineNatheoEditorModule';
import { closingBracket, DESTINATION, destinationOf } from '@/vue/Composables/Admin/Editor/NatheoEditor/markdownInline';
import { readImageLayout } from '@/vue/Composables/Admin/Editor/NatheoEditor/imageLayout';
import { videoNodeView } from '@/vue/Composables/Admin/Editor/NatheoEditor/videoNodeView';
import { videoSource } from '@/vue/Composables/Global/videoSource';
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import type { NatheoEditorTranslate } from '@/ts/Admin/Editor/NatheoEditor/NatheoEditor.type';

/** Vidéo sélectionnée : la sous-barre est montrée */
export const onVideo = (editor: Editor): boolean =>
  editor.state.selection instanceof NodeSelection && editor.state.selection.node.type.name === 'video';

/**
 * Nœud de la vidéo, en ligne comme une image ; lu avant l'image (priorité 99, sous les 100 de l'image) parce que le
 * dernier tokenizer enregistré est essayé le premier
 * @param translate traducteur de la légende
 */
export const NatheoVideo = (translate?: NatheoEditorTranslate) =>
  Node.create({
    name: 'video',
    priority: 99,
    group: 'inline',
    inline: true,
    atom: true,
    selectable: true,
    draggable: true,

    addAttributes() {
      return {
        src: { default: '' },
        // Texte entre crochets, tel qu'écrit dans le Markdown
        title: { default: '' },
        // Titre entre guillemets de la destination, gardé tel quel
        markdownTitle: { default: null },
        // Attributs {…} écrits après la vidéo, sans effet sur le site, gardés tels quels
        layout: { default: '' },
      };
    },

    parseHTML() {
      return [
        {
          tag: 'span[data-natheo-video]',
          getAttrs: (element: HTMLElement) => ({
            src: element.dataset.src ?? '',
            title: element.dataset.title ?? '',
          }),
        },
      ];
    },

    renderHTML({ node }) {
      return ['span', { 'data-natheo-video': '', 'data-src': node.attrs.src, 'data-title': node.attrs.title }];
    },

    markdownTokenizer: {
      name: 'video',
      level: 'inline',
      start: (src: string) => src.indexOf('!['),
      tokenize: (src: string) => {
        if (!src.startsWith('![')) return undefined;
        const end = closingBracket(src.slice(1)) + 1;
        if (end < 1) return undefined;
        const destination = DESTINATION.exec(src.slice(end + 1));
        if (destination === null) return undefined;
        const { href, title } = destinationOf(destination);
        if (videoSource(href) === null) return undefined;
        const layout = readImageLayout(src.slice(end + 1 + destination[0].length))?.raw ?? '';
        return {
          type: 'video',
          raw: src.slice(0, end + 1) + destination[0] + layout,
          href,
          title,
          text: src.slice(2, end),
          layout,
        };
      },
    },

    parseMarkdown: (token, helpers) =>
      helpers.createNode('video', {
        src: token.href,
        title: token.text,
        markdownTitle: token.title ?? null,
        layout: token.layout ?? '',
      }),

    renderMarkdown: (node) => {
      const { src, title, markdownTitle, layout } = node.attrs ?? {};
      const destination = markdownTitle ? `${src} "${markdownTitle}"` : src;
      return `![${title ?? ''}](${destination})${layout ?? ''}`;
    },

    addNodeView() {
      return videoNodeView(translate);
    },
  });

export default defineNatheoEditorModule({
  id: 'video',
  position: 115,
  extensions: ({ t: translate }) => [NatheoVideo(translate)],
  dialog: () => import('@admin/Editors/NatheoEditor/Modules/Video/VideoDialog.vue').then((loaded) => loaded.default),
  commands: [
    {
      id: 'video',
      label: t('admin_ui.natheo_editor.command.video'),
      hint: t('admin_ui.natheo_editor.hint.video'),
      icon: 'video',
      group: 'insert',
      isActive: onVideo,
    },
    {
      id: 'videoEdit',
      label: t('admin_ui.natheo_editor.video_edit'),
      icon: 'edit',
      group: 'video',
      shortcut: 'Enter',
      visible: onVideo,
      doubleClick: 'video',
    },
    {
      id: 'videoRemove',
      label: t('admin_ui.natheo_editor.video_remove'),
      icon: 'trash',
      group: 'video',
      visible: onVideo,
      run: (editor) => editor.chain().focus().deleteSelection().run(),
    },
  ],
});
