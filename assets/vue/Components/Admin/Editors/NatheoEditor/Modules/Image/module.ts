/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Module image de Natheo-Editor : images du texte affichées et gardées, insertion par adresse, taille et alignement
 */
import Image from '@tiptap/extension-image';
import type { Editor } from '@tiptap/core';
import { defineNatheoEditorModule } from '@/vue/Composables/Admin/Editor/NatheoEditor/defineNatheoEditorModule';
import { closingBracket, DESTINATION, destinationOf } from '@/vue/Composables/Admin/Editor/NatheoEditor/markdownInline';
import {
  IMAGE_ALIGNS,
  IMAGE_SIZES,
  imageLayoutClasses,
  layoutFromClass,
  readImageLayout,
  writeImageLayout,
} from '@/vue/Composables/Admin/Editor/NatheoEditor/imageLayout';
import { IMAGE_SIZE_LABELS, imageNodeView } from '@/vue/Composables/Admin/Editor/NatheoEditor/imageNodeView';
import { translationKey as t } from '@/vue/Composables/Admin/Screen/defineScreen';
import type { NatheoEditorCommand, NatheoEditorTranslate } from '@/ts/Admin/Editor/NatheoEditor/NatheoEditor.type';
import type {
  NatheoEditorImageAlign,
  NatheoEditorImageSize,
} from '@/ts/Admin/Editor/NatheoEditor/NatheoEditorImage.type';
import type { IconName } from '@/ts/Global/Ui/UiIcon.type';

/** Image sélectionnée : la sous-barre est montrée */
const onImage = (editor: Editor): boolean => editor.isActive('image');

/**
 * Image suivie de sa taille ou de son alignement, lue avant le lecteur qui laisserait les attributs bruts
 * @param translate traducteur de l'étiquette des poignées
 */
const NatheoImage = (translate?: NatheoEditorTranslate) =>
  Image.extend({
    addAttributes() {
      return {
        ...this.parent?.(),
        size: {
          default: null,
          parseHTML: (element: HTMLElement) => layoutFromClass(element, IMAGE_SIZES),
          renderHTML: (attributes: { size: NatheoEditorImageSize | null }) =>
            attributes.size ? { class: imageLayoutClasses({ size: attributes.size }).join(' ') } : {},
        },
        align: {
          default: null,
          parseHTML: (element: HTMLElement) => layoutFromClass(element, IMAGE_ALIGNS),
          renderHTML: (attributes: { align: NatheoEditorImageAlign | null }) =>
            attributes.align ? { class: imageLayoutClasses({ align: attributes.align }).join(' ') } : {},
        },
      };
    },

    markdownTokenizer: {
      name: 'image',
      level: 'inline',
      start: (src: string) => src.indexOf('!['),
      tokenize: (src: string) => {
        if (!src.startsWith('![')) return undefined;
        const end = closingBracket(src.slice(1)) + 1;
        if (end < 1) return undefined;
        const destination = DESTINATION.exec(src.slice(end + 1));
        if (destination === null) return undefined;
        const layout = readImageLayout(src.slice(end + 1 + destination[0].length));
        if (layout === null) return undefined;
        const { href, title } = destinationOf(destination);
        return {
          type: 'image',
          raw: src.slice(0, end + 1) + destination[0] + layout.raw,
          href,
          title,
          text: src.slice(2, end),
          size: layout.size,
          align: layout.align,
        };
      },
    },

    parseMarkdown: (token, helpers) =>
      helpers.createNode('image', {
        src: token.href,
        title: token.title,
        alt: token.text,
        size: token.size ?? null,
        align: token.align ?? null,
      }),

    renderMarkdown(node, helpers, context) {
      const image = this.parent?.(node, helpers, context) ?? '';
      return image + writeImageLayout({ size: node.attrs?.size, align: node.attrs?.align });
    },

    addNodeView() {
      return imageNodeView(translate);
    },
  });

/**
 * Commande de la sous-barre « Image » : taille ou alignement, retiré quand il est déjà actif
 * @param id
 * @param attribute
 * @param value
 * @param label
 * @param icon
 */
const layoutCommand = (
  id: string,
  attribute: 'size' | 'align',
  value: string,
  label: string,
  icon: IconName
): NatheoEditorCommand => ({
  id,
  label,
  icon,
  group: attribute === 'size' ? 'imageSize' : 'imageAlign',
  visible: onImage,
  isActive: (editor) => editor.getAttributes('image')[attribute] === value,
  // L'image reste sélectionnée, avec sa sous-barre
  run: (editor) => {
    const active = editor.getAttributes('image')[attribute] === value;
    const { from } = editor.state.selection;
    editor
      .chain()
      .focus()
      .updateAttributes('image', { [attribute]: active ? null : value })
      .setNodeSelection(from)
      .run();
  },
});

export default defineNatheoEditorModule({
  id: 'image',
  position: 110,
  // Dans le texte comme en Markdown, où une image est un élément du paragraphe
  extensions: ({ t: translate }) => [NatheoImage(translate).configure({ inline: true, allowBase64: false })],
  dialog: () => import('@admin/Editors/NatheoEditor/Modules/Image/ImageDialog.vue').then((loaded) => loaded.default),
  commands: [
    {
      id: 'image',
      label: t('admin_ui.natheo_editor.command.image'),
      hint: t('admin_ui.natheo_editor.hint.image'),
      icon: 'image',
      group: 'insert',
      isActive: onImage,
    },
    layoutCommand('imageSizeSmall', 'size', 'small', IMAGE_SIZE_LABELS.small, 'image'),
    layoutCommand('imageSizeMedium', 'size', 'medium', IMAGE_SIZE_LABELS.medium, 'image'),
    layoutCommand('imageSizeLarge', 'size', 'large', IMAGE_SIZE_LABELS.large, 'image'),
    layoutCommand('imageSizeFull', 'size', 'full', IMAGE_SIZE_LABELS.full, 'image'),
    layoutCommand('imageAlignLeft', 'align', 'left', t('admin_ui.natheo_editor.image_align.left'), 'align-left'),
    layoutCommand(
      'imageAlignCenter',
      'align',
      'center',
      t('admin_ui.natheo_editor.image_align.center'),
      'align-center'
    ),
    layoutCommand('imageAlignRight', 'align', 'right', t('admin_ui.natheo_editor.image_align.right'), 'align-right'),
  ],
});
