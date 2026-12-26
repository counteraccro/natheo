import { describe, expect, it } from 'vitest';
import { TextSelection } from '@tiptap/pm/state';
import { command, coreEditor, rewrite } from '@tests/vue/Components/Admin/Editors/NatheoEditor/Modules/support';
import { insertCarousel } from '@/vue/Composables/Admin/Editor/NatheoEditor/carouselNode';
import { natheoEditorModules } from '@/vue/Composables/Admin/Editor/NatheoEditor/natheoEditorModules';
import { commandsOf } from '@/vue/Composables/Admin/Editor/NatheoEditor/useNatheoEditorView';
import { editorProps } from '@tests/vue/Composables/Admin/Editor/NatheoEditor/support';
import type { Editor } from '@tiptap/core';

/** Numéros des carrousels du document */
const carousels = (editor: Editor): number[] => {
  const ids: number[] = [];
  editor.state.doc.descendants((node) => {
    if (node.type.name === 'carousel') ids.push(node.attrs.id);
  });
  return ids;
};

describe('module carousel', () => {
  it('lit une référence seule sur sa ligne et la réécrit à l’identique', () => {
    const text = '[[carousel:3]]\n\nTexte\n\n> [[carousel:30]]';
    expect(carousels(coreEditor(text))).toEqual([3, 30]);
    expect(rewrite(text)).toBe(text);
    expect(rewrite('[[carousel:3]]\nTexte')).toBe('[[carousel:3]]\n\nTexte');
  });

  it.each([
    ['dans une phrase', 'Voir [[carousel:3]] ici'],
    ['à la suite d’un paragraphe', 'Texte\n[[carousel:3]]'],
    ['dans du code', '```\n[[carousel:3]]\n```'],
    ['en ligne indentée', '    [[carousel:3]]'],
    ['dans un tableau', '| a |\n|---|\n| [[carousel:3]] |'],
    ['de numéro nul', '[[carousel:0]]'],
    ['de numéro trop long', '[[carousel:1234567890]]'],
  ])('garde en texte une référence %s', (_, text) => {
    expect(carousels(coreEditor(text))).toEqual([]);
  });

  it('insère au curseur et continue la saisie après le carrousel', () => {
    const editor = coreEditor('Avant');
    editor.commands.setTextSelection(6);
    insertCarousel(editor, 3);
    expect(editor.state.selection).toBeInstanceOf(TextSelection);
    editor.commands.insertContent('Après');
    expect(editor.getMarkdown()).toBe('Avant\n\n[[carousel:3]]\n\nAprès');
  });

  it('montre la sous-barre sur un carrousel sélectionné et le retire', () => {
    const editor = coreEditor('Avant\n\n[[carousel:3]]\n\nAprès');
    const edit = command('carouselEdit');
    expect(edit.visible?.(editor)).toBe(false);
    editor.commands.setNodeSelection(7);
    expect(edit.visible?.(editor)).toBe(true);
    command('carouselRemove').run?.(editor);
    expect(editor.getMarkdown()).toBe('Avant\n\nAprès');
  });

  it('cache l’insertion et le changement sans accès aux carrousels, pas le retrait', () => {
    const ids = commandsOf(natheoEditorModules(), { props: editorProps(), can: () => false }).map(({ id }) => id);
    expect(ids).not.toContain('carousel');
    expect(ids).not.toContain('carouselEdit');
    expect(ids).toContain('carouselRemove');
  });
});
