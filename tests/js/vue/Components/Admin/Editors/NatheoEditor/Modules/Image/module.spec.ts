import { describe, expect, it } from 'vitest';
import { NodeSelection } from '@tiptap/pm/state';
import { command, coreEditor, rewrite } from '@tests/vue/Components/Admin/Editors/NatheoEditor/Modules/support';
import { markdownOf } from '@/vue/Composables/Admin/Editor/NatheoEditor/useNatheoEditor';
import { natheoEditorModules } from '@/vue/Composables/Admin/Editor/NatheoEditor/natheoEditorModules';
import type { Editor } from '@tiptap/core';

/**
 * Sélectionne la première image du document
 * @param editor
 */
const selectImage = (editor: Editor): void => {
  let position = -1;
  editor.state.doc.descendants((node, pos) => {
    if (position < 0 && node.type.name === 'image') position = pos;
  });
  editor.view.dispatch(editor.state.tr.setSelection(NodeSelection.create(editor.state.doc, position)));
};

describe('module image', () => {
  it('garde une image seule ou dans le texte', () => {
    expect(rewrite('![Logo](/assets/logo.png "Titre")')).toBe('![Logo](/assets/logo.png "Titre")');
    expect(rewrite('Avant ![a](/a.png) après')).toBe('Avant ![a](/a.png) après');
  });

  it('lit et réécrit la taille et l’alignement, taille en premier', () => {
    expect(rewrite('Avant ![a](/a.png){.image-medium} après')).toBe('Avant ![a](/a.png){.image-medium} après');
    expect(rewrite('![b](/b.png "B"){.image-right .image-small}')).toBe('![b](/b.png "B"){.image-small .image-right}');
    const editor = coreEditor('![b](/b.png){.image-large .image-center}');
    expect(editor.state.doc.firstChild?.firstChild?.attrs).toMatchObject({ size: 'large', align: 'center' });
  });

  it('garde bruts les attributs qui ne sont pas une taille et un alignement', () => {
    expect(rewrite('![a](/a.png){.image-geante}')).toBe('![a](/a.png){.image-geante}');
    expect(rewrite('![a](/a.png){.image-small #ancre}')).toBe('![a](/a.png){.image-small #ancre}');
    const editor = coreEditor('![a](/a.png){.image-small #ancre}');
    expect(editor.state.doc.firstChild?.firstChild?.attrs).toMatchObject({ size: null });
  });

  it('lit le texte alternatif comme une image sans attributs', () => {
    const alt = (markdown: string) => coreEditor(markdown).state.doc.firstChild?.firstChild?.attrs.alt;
    expect(alt('![a \\* [b]](/a.png){.image-small}')).toBe(alt('![a \\* [b]](/a.png)'));
  });

  it('ouvre la fenêtre du module', () => {
    expect(command('image').run).toBeUndefined();
  });

  it('montre la taille et l’alignement sur une image sélectionnée, et les retire au second clic', () => {
    const editor = coreEditor('Texte ![a](/a.png)');
    const medium = command('imageSizeMedium');
    const right = command('imageAlignRight');
    expect(medium.visible?.(editor)).toBe(false);
    selectImage(editor);
    expect(medium.visible?.(editor)).toBe(true);
    medium.run?.(editor);
    right.run?.(editor);
    expect(medium.isActive?.(editor)).toBe(true);
    expect(markdownOf(editor, natheoEditorModules())).toBe('Texte ![a](/a.png){.image-medium .image-right}');
    medium.run?.(editor);
    expect(markdownOf(editor, natheoEditorModules())).toBe('Texte ![a](/a.png){.image-right}');
  });
});
