/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Carrousel de Natheo-Editor : référence [[carousel:3]] seule sur sa ligne, lue comme un bloc
 */
import { Node, type Editor, type NodeViewRenderer } from '@tiptap/core';
import { NodeSelection, Plugin, TextSelection } from '@tiptap/pm/state';
import type { Node as DocumentNode } from '@tiptap/pm/model';
import { LEADING_REFERENCE } from '@/vue/Composables/Admin/Editor/NatheoEditor/carouselPattern';

/**
 * Un tableau du document contient un carrousel
 * @param doc
 */
const hasCarouselInTable = (doc: DocumentNode): boolean => {
  let found = false;
  doc.descendants((node, _position, parent) => {
    if (node.type.name === 'carousel' && parent?.type.spec.tableRole !== undefined) found = true;
    return !found;
  });
  return found;
};

/** Carrousel sélectionné : la sous-barre est montrée */
export const onCarousel = (editor: Editor): boolean =>
  editor.state.selection instanceof NodeSelection && editor.state.selection.node.type.name === 'carousel';

/**
 * Nœud du carrousel
 * @param view carte affichée dans l'éditeur
 */
export const NatheoCarousel = (view: () => NodeViewRenderer) =>
  Node.create({
    name: 'carousel',
    group: 'block',
    atom: true,
    selectable: true,
    draggable: true,

    addAttributes() {
      return {
        id: {
          default: 0,
          parseHTML: (element) => Number(element.dataset.natheoCarousel),
          renderHTML: ({ id }) => ({ 'data-natheo-carousel': id }),
        },
      };
    },

    parseHTML() {
      return [{ tag: 'div[data-natheo-carousel]' }];
    },

    renderHTML({ HTMLAttributes }) {
      return ['div', HTMLAttributes];
    },

    markdownTokenizer: {
      name: 'carousel',
      level: 'block',
      // Jamais au milieu d'un paragraphe, où la référence reste du texte
      start: () => -1,
      tokenize: (src: string, tokens: { type?: string }[]) => {
        // Suite du texte d'un élément de liste serrée, sans ligne vide avant la référence
        if (['text', 'paragraph'].includes(tokens[tokens.length - 1]?.type ?? '')) return undefined;
        const match = LEADING_REFERENCE.exec(src);
        return match ? { type: 'carousel', raw: match[0], carousel: Number(match[1]) } : undefined;
      },
    },

    parseMarkdown: (token, helpers) => helpers.createNode('carousel', { id: token.carousel }),

    renderMarkdown: (node) => `[[carousel:${node.attrs?.id}]]`,

    addNodeView() {
      return view();
    },

    // Dépôt ou collage dans une cellule, écrite sur une seule ligne
    addProseMirrorPlugins() {
      return [new Plugin({ filterTransaction: (tr) => !tr.docChanged || !hasCarouselInTable(tr.doc) })];
    },
  });

/**
 * Insère un carrousel et place le curseur dans le texte suivant, un paragraphe étant ajouté s'il n'y en a pas
 * @param editor
 * @param id
 */
export function insertCarousel(editor: Editor, id: number): void {
  editor
    .chain()
    .focus()
    .insertContent({ type: 'carousel', attrs: { id } })
    .command(({ tr, dispatch, state }) => {
      if (!(tr.selection instanceof NodeSelection)) return true;
      const end = tr.selection.to;
      const next = tr.doc.resolve(end).nodeAfter;
      if (!dispatch) return true;
      if (!next?.isTextblock) tr.insert(end, state.schema.nodes.paragraph.create());
      tr.setSelection(TextSelection.create(tr.doc, end + 1));
      return true;
    })
    .run();
}
