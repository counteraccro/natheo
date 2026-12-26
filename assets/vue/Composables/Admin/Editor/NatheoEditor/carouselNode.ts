/**
 * @author Gourdon Aymeric
 * @version 1.0
 * Carrousel de Natheo-Editor : référence [[carousel:3]] seule sur sa ligne, lue comme un bloc
 */
import { Node, type Editor, type NodeViewRenderer } from '@tiptap/core';
import { NodeSelection, TextSelection } from '@tiptap/pm/state';

/** Référence en tête du texte, avec les mêmes limites que la lecture du serveur (CarouselReference) */
const REFERENCE = /^ {0,3}\[\[carousel:([1-9]\d{0,8})\]\][ \t]*(?:\n+|$)/;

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
      tokenize: (src: string) => {
        const match = REFERENCE.exec(src);
        return match ? { type: 'carousel', raw: match[0], carousel: Number(match[1]) } : undefined;
      },
    },

    parseMarkdown: (token, helpers) => helpers.createNode('carousel', { id: token.carousel }),

    renderMarkdown: (node) => `[[carousel:${node.attrs?.id}]]`,

    addNodeView() {
      return view();
    },
  });

/**
 * Insère un carrousel et place le curseur dans le paragraphe suivant, ajouté à la fin du texte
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
      if (dispatch && next === null) tr.insert(end, state.schema.nodes.paragraph.create());
      if (dispatch && (next === null || next.isTextblock)) tr.setSelection(TextSelection.create(tr.doc, end + 1));
      return true;
    })
    .run();
}
